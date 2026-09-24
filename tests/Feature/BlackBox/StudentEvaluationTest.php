<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Student\AddEvaluation;
use App\Livewire\Student\EvaluateList;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| BLACK BOX — a student evaluates a lecturer
|--------------------------------------------------------------------------
|
| Specification:
|   1. A student may evaluate a lecturer once per course and session, and only
|      when enrolled in that course, paired with that lecturer, in the ACTIVE
|      session, while evaluation is OPEN.
|   2. Every one of the 12 questions must be answered with a whole number 1–5.
|   3. Nothing is saved for an incomplete, invalid, repeated or unauthorised
|      submission.
|
| Techniques: equivalence classes (valid / invalid), boundary values (0, 1, 5,
| 6), decision-table style refusals (each rule broken on its own).
*/

beforeEach(function () {
    $this->world = qaWorld();
    $this->student = qaStudent($this->world, '23BE001');
    $this->lecturer = qaLecturer($this->world, '1454');
    qaEnrol($this->student, $this->lecturer, $this->world);

    $this->openForm = fn ($student = null, $lecturer = null) => Livewire::actingAs(($student ?? $this->student)->user)
        ->test(AddEvaluation::class, [
            'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'],
            'lecturer_id' => ($lecturer ?? $this->lecturer)->lecturer_id,
        ]);

    $this->answerAll = function ($form, $score = 4, array $skip = []) {
        foreach (range(1, 12) as $q) {
            if (! in_array($q, $skip, true)) {
                $form->set("scores.{$q}", $score);
            }
        }

        return $form;
    };

    $this->savedRows = fn () => DB::table('evaluation')->count();
});

/* ---------- valid class ---------- */

it('saves 12 answers and returns to the list when the form is complete', function () {
    $form = ($this->openForm)();

    expect($form->get('sections'))->toHaveCount(3);   // course · teaching · teaching aids

    ($this->answerAll)($form, 4)
        ->call('submitEvaluation')
        ->assertRedirect(route('student.evaluatelist'));

    expect(($this->savedRows)())->toBe(12);

    $row = DB::table('evaluation')->first();
    expect($row->student_id)->toBe($this->student->student_id)
        ->and($row->lecturer_id)->toBe($this->lecturer->lecturer_id)
        ->and($row->course_id)->toBe($this->world['course_id'])
        ->and($row->academic_sessions_id)->toBe($this->world['session_id'])
        ->and($row->score)->toBe(4);
});

it('keeps each answer against its own question', function () {
    $form = ($this->openForm)();

    foreach (range(1, 12) as $q) {
        $form->set("scores.{$q}", ($q % 5) + 1);   // 2,3,4,5,1,2 …
    }

    $form->call('submitEvaluation');

    foreach (range(1, 12) as $q) {
        expect((int) DB::table('evaluation')->where('question_id', $q)->value('score'))->toBe(($q % 5) + 1);
    }
});

it('accepts the lowest and highest ratings (boundary 1 and 5)', function (int $score) {
    ($this->answerAll)(($this->openForm)(), $score)->call('submitEvaluation');

    expect(DB::table('evaluation')->where('score', $score)->count())->toBe(12);
})->with([1, 5]);

it('accepts ratings that arrive as text, the way a browser sends them', function () {
    ($this->answerAll)(($this->openForm)(), '3')->call('submitEvaluation');

    expect(DB::table('evaluation')->where('score', 3)->count())->toBe(12);
});

/* ---------- invalid class: values outside 1–5 ---------- */

it('refuses a rating outside 1 to 5 (boundary 0 and 6) and saves nothing', function (int $bad) {
    $form = ($this->openForm)();
    ($this->answerAll)($form, 4, skip: [7]);

    $form->set('scores.7', $bad)                 // out-of-range pick is thrown away on the spot
        ->assertSet('scores.7', null)
        ->call('submitEvaluation');

    expect(($this->savedRows)())->toBe(0);
})->with([0, 6, -1, 100]);

/* ---------- invalid class: incomplete ---------- */

it('saves nothing when a single question is unanswered', function () {
    $form = ($this->openForm)();

    ($this->answerAll)($form, 5, skip: [12])->call('submitEvaluation')->assertNoRedirect();

    expect(($this->savedRows)())->toBe(0);
});

it('saves nothing when nothing is answered', function () {
    ($this->openForm)()->call('submitEvaluation')->assertNoRedirect();

    expect(($this->savedRows)())->toBe(0);
});

it('lets the student start over with "reset"', function () {
    $form = ($this->answerAll)(($this->openForm)(), 3);

    $form->call('resetForm');

    foreach (range(1, 12) as $q) {
        $form->assertSet("scores.{$q}", null);
    }
});

/* ---------- decision table: each rule broken on its own ---------- */

it('turns a student away who has already evaluated this lecturer', function () {
    ($this->answerAll)(($this->openForm)(), 4)->call('submitEvaluation');

    ($this->openForm)()->assertRedirect(route('student.evaluatelist'));

    expect(($this->savedRows)())->toBe(12);   // still only the first evaluation
});

it('does not save a second evaluation when the same form is submitted twice', function () {
    $form = ($this->answerAll)(($this->openForm)(), 4);

    $form->call('submitEvaluation');
    $form->call('submitEvaluation');

    expect(($this->savedRows)())->toBe(12);
});

it('turns away a student who is not paired with that lecturer', function () {
    $other = qaLecturer($this->world, '2000');   // teaches, but not this student

    ($this->openForm)(lecturer: $other)->assertRedirect(route('student.evaluatelist'));
});

it('turns away a student who is not enrolled in the course', function () {
    $stranger = qaStudent($this->world, '23BE999');   // no enrolment, no pairing

    ($this->openForm)($stranger)->assertRedirect(route('student.evaluatelist'));
});

it('turns away everyone while the evaluation period is closed', function () {
    DB::table('academic_sessions')->update(['evaluation_open' => 'N']);

    ($this->openForm)()->assertRedirect(route('student.evaluatelist'));

    expect(($this->savedRows)())->toBe(0);
});

it('refuses the save if the period closes while the form is open', function () {
    $form = ($this->answerAll)(($this->openForm)(), 4);

    DB::table('academic_sessions')->update(['evaluation_open' => 'N']);   // admin closes it meanwhile

    $form->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(($this->savedRows)())->toBe(0);
});

it('refuses the save if the pairing is removed while the form is open', function () {
    $form = ($this->answerAll)(($this->openForm)(), 4);

    DB::table('student_lecturer_assignments')->delete();   // e.g. a re-import

    $form->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(($this->savedRows)())->toBe(0);
});

it('turns away a student for a session that is no longer the active one', function () {
    $old = DB::table('academic_sessions')->insertGetId([
        'session_code' => '1261', 'academic_year' => '2025/2026', 'term' => 2,
        'programme_type_id' => $this->world['type_id'], 'status' => 'N', 'evaluation_open' => 'N',
    ]);

    Livewire::actingAs($this->student->user)
        ->test(AddEvaluation::class, [
            'course_id' => $this->world['course_id'], 'academic_sessions_id' => $old,
            'lecturer_id' => $this->lecturer->lecturer_id,
        ])
        ->assertRedirect(route('student.evaluatelist'));
});

/* ---------- role boundary: only students ---------- */

it('keeps lecturers and admins out of the evaluation form', function (string $role) {
    $this->withoutVite();

    $user = $role === 'Lecturer' ? $this->lecturer->user : qaUser('Admin');

    $this->actingAs($user)
        ->get(route('student.addevaluation', [
            $this->world['course_id'], $this->world['session_id'], $this->lecturer->lecturer_id,
        ]))
        ->assertRedirect(route('home'));
})->with(['Lecturer', 'Admin']);

/* ---------- what the student sees on the list ---------- */

it('lists only the lecturers who teach this student', function () {
    $this->withoutVite();

    $mine = $this->lecturer->user;
    $other = qaLecturer($this->world, '2000');
    $stranger = qaStudent($this->world, '23BE555');
    qaEnrol($stranger, $other, $this->world);   // teaches somebody else

    Livewire::actingAs($this->student->user)
        ->test(EvaluateList::class)
        ->assertSee($mine->name)
        ->assertDontSee($other->user->name);
});
