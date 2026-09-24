<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Student\AddEvaluation;
use App\Models\Questionnaire_Question;
use App\Models\Questionnaires;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| WHITE BOX — paths through App\Livewire\Student\AddEvaluation
|--------------------------------------------------------------------------
|
| Written with the source open: one test per guard in mount() and per early
| return in submitEvaluation(), plus the loops in loadQuestions() and
| expectedQuestionIds(). Where the source says "client-writable", the test
| plays the client and writes it.
*/

beforeEach(function () {
    $this->world = qaWorld();
    $this->student = qaStudent($this->world);
    $this->lecturer = qaLecturer($this->world);
    qaEnrol($this->student, $this->lecturer, $this->world);

    $this->open = fn ($user = null, array $override = []) => Livewire::actingAs($user ?? $this->student->user)
        ->test(AddEvaluation::class, $override + [
            'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'],
            'lecturer_id' => $this->lecturer->lecturer_id,
        ]);

    $this->fill = function ($form, $score = 4) {
        foreach (range(1, 12) as $q) {
            $form->set("scores.{$q}", $score);
        }

        return $form;
    };

    $this->rows = fn () => DB::table('evaluation')->count();
});

/* ============================ mount() guards ============================ */

it('mount: a user with no student profile is sent back to the list', function () {
    ($this->open)(qaUser('Student'))->assertRedirect(route('student.evaluatelist'));
});

it('mount: no active session for the student\'s programme type is refused', function () {
    DB::table('academic_sessions')->update(['status' => 'N']);

    ($this->open)()->assertRedirect(route('student.evaluatelist'));
});

it('mount: a student whose programme has no type finds no session', function () {
    DB::table('programmes')->update(['programme_type_id' => null]);

    ($this->open)()->assertRedirect(route('student.evaluatelist'));
});

it('mount: the session in the URL must be the active one', function () {
    ($this->open)(override: ['academic_sessions_id' => $this->world['session_id'] + 999])
        ->assertRedirect(route('student.evaluatelist'));
});

it('mount: casts the URL ids to integers', function () {
    $form = ($this->open)(override: [
        'course_id' => (string) $this->world['course_id'],
        'academic_sessions_id' => (string) $this->world['session_id'],
        'lecturer_id' => (string) $this->lecturer->lecturer_id,
    ]);

    $form->assertSet('course_id', $this->world['course_id'])->assertNoRedirect();
});

it('mount: enrolment in a DIFFERENT course does not count', function () {
    $other = DB::table('courses')->insertGetId(['course_code' => 'XXXX1000', 'course_name' => 'OTHER', 'credit_hours' => 3]);

    ($this->open)(override: ['course_id' => $other])->assertRedirect(route('student.evaluatelist'));
});

it('mount: enrolment without a pairing is refused (the two checks are separate)', function () {
    DB::table('student_lecturer_assignments')->delete();

    ($this->open)()->assertRedirect(route('student.evaluatelist'));
});

it('mount: a pairing without an enrolment is refused', function () {
    DB::table('subject_enrollment')->delete();

    ($this->open)()->assertRedirect(route('student.evaluatelist'));
});

it('mount: fills the header from the verified pairing', function () {
    ($this->open)()
        ->assertSet('coursescode', 'PBIM3073')
        ->assertSet('coursesname', 'PEDAGOGI')
        ->assertSet('lecturername', $this->lecturer->user->name);
});

/* ======================== loadQuestions() branches ======================== */

it('loadQuestions: creates the questionnaire and copies the 12 default questions on first open', function () {
    expect(Questionnaires::count())->toBe(0);

    ($this->open)();

    expect(Questionnaires::count())->toBe(1)
        ->and(Questionnaire_Question::count())->toBe(12);
});

it('loadQuestions: opening again does not copy the questions a second time', function () {
    ($this->open)();
    ($this->open)();

    expect(Questionnaires::count())->toBe(1)
        ->and(Questionnaire_Question::count())->toBe(12);
});

it('loadQuestions: re-seeds a questionnaire that exists but is empty', function () {
    Questionnaires::create(['course_id' => $this->world['course_id'], 'academic_sessions_id' => $this->world['session_id']]);

    ($this->open)();

    expect(Questionnaire_Question::count())->toBe(12);
});

it('loadQuestions: a question whose order is outside every section is not shown and not expected', function () {
    DB::table('question')->insert(['question_id' => 13, 'question_text' => 'Orphan', 'order_no' => 13]);

    $form = ($this->open)();

    expect(array_keys($form->get('scores')))->not->toContain(13)
        ->and($form->get('scores'))->toHaveCount(12);

    ($this->fill)($form)->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(($this->rows)())->toBe(12);   // the orphan question does not block completion
});

it('loadQuestions: a section with no questions is left out of the form', function () {
    DB::table('question')->whereBetween('order_no', [11, 12])->delete();

    expect(($this->open)()->get('sections'))->toHaveCount(2);
});

/* ========================= progress helpers ========================= */

it('progress: 0 % and not complete when nothing is answered', function () {
    $form = ($this->open)();

    expect($form->instance()->getCompletionPercentage())->toEqual(0)
        ->and($form->instance()->isComplete())->toBeFalse();
});

it('progress: 50 % at six of twelve, 100 % and complete at twelve', function () {
    $form = ($this->open)();

    foreach (range(1, 6) as $q) {
        $form->set("scores.{$q}", 3);
    }
    expect($form->instance()->getCompletionPercentage())->toEqual(50)
        ->and($form->instance()->isComplete())->toBeFalse();

    ($this->fill)($form);
    expect($form->instance()->getCompletionPercentage())->toEqual(100)
        ->and($form->instance()->isComplete())->toBeTrue();
});

it('progress: an empty form (no questions at all) is 0 % and never "complete"', function () {
    $component = new AddEvaluation;
    $component->scores = [];

    expect($component->getCompletionPercentage())->toEqual(0)
        ->and($component->isComplete())->toBeFalse();
});

/* ================= updatedScores(): the range guard ================= */

it('updatedScores: keeps 1..5, wipes anything else, and flashes an error', function (mixed $value, bool $kept) {
    $form = ($this->open)()->set('scores.3', $value);

    $kept ? $form->assertSet('scores.3', $value) : $form->assertSet('scores.3', null);
})->with([
    'lower bound 1' => [1, true],
    'upper bound 5' => [5, true],
    'below (0)' => [0, false],
    'above (6)' => [6, false],
    'negative' => [-3, false],
    'null is allowed' => [null, true],
]);

/* ================ submitEvaluation(): every early return ================ */

it('submit: a tampered form with an EXTRA question id is rejected as out of date', function () {
    $form = ($this->fill)(($this->open)());
    $form->set('scores.99', 5)->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(($this->rows)())->toBe(0);
});

it('submit: a form that no longer matches the questionnaire (a question was removed meanwhile) is rejected as out of date', function () {
    $form = ($this->fill)(($this->open)());

    Questionnaire_Question::where('question_id', 12)->delete();   // admin edits the questionnaire while the student is on the form

    $form->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(($this->rows)())->toBe(0);
});

it('submit: saves the questions from the database, not the ids the client sent', function () {
    $form = ($this->fill)(($this->open)());
    $form->call('submitEvaluation');

    expect(DB::table('evaluation')->pluck('question_id')->sort()->values()->all())->toBe(range(1, 12));
});

it('submit: a non-numeric answer is refused with nothing saved', function () {
    $form = ($this->fill)(($this->open)());
    $form->set('scores.5', 'abc')->call('submitEvaluation');

    expect(($this->rows)())->toBe(0);
});

it('submit: an empty-string answer counts as unanswered', function () {
    $form = ($this->fill)(($this->open)());
    $form->set('scores.5', '')->call('submitEvaluation')->assertNoRedirect();

    expect(($this->rows)())->toBe(0);
});

it('submit: a decimal such as 3.5 is refused by the integer rule', function () {
    $form = ($this->fill)(($this->open)());
    $form->set('scores.5', 3.5)->call('submitEvaluation');

    expect(($this->rows)())->toBe(0);
});

it('submit: fails safely when the questionnaire has vanished (403)', function () {
    $form = ($this->fill)(($this->open)());

    Questionnaire_Question::query()->delete();
    Questionnaires::query()->delete();

    $form->call('submitEvaluation')->assertForbidden();

    expect(($this->rows)())->toBe(0);
});

it('submit: fails safely when the questionnaire has no questions (403)', function () {
    $form = ($this->fill)(($this->open)());

    Questionnaire_Question::query()->delete();

    $form->call('submitEvaluation')->assertForbidden();

    expect(($this->rows)())->toBe(0);
});

it('submit: a student profile with no matric number cannot submit', function () {
    $form = ($this->fill)(($this->open)());

    DB::table('student')->update(['matric_number' => '']);

    $form->call('submitEvaluation')->assertNoRedirect();

    expect(($this->rows)())->toBe(0);
});

it('submit: a second submit after success is caught by the duplicate check', function () {
    $form = ($this->fill)(($this->open)());
    $form->call('submitEvaluation');
    $form->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(($this->rows)())->toBe(12);
});

it('submit: the database refuses a duplicate row even if the application checks are bypassed', function () {
    $form = ($this->fill)(($this->open)());
    $form->call('submitEvaluation');

    $row = (array) DB::table('evaluation')->first();
    unset($row['evaluation_id'], $row['id']);

    expect(fn () => DB::table('evaluation')->insert($row))->toThrow(UniqueConstraintViolationException::class);
});

/* ================ #[Locked] properties: the client cannot write them ================ */

it('locked: course, session and lecturer ids cannot be changed from the browser', function (string $property) {
    expect(fn () => ($this->open)()->set($property, 999))->toThrow(Exception::class, 'Cannot update locked property');
})->with(['course_id', 'academic_sessions_id', 'lecturer_id']);
