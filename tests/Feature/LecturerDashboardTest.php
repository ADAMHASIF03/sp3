<?php

use App\Livewire\Lecturer\LecturerDashboard;
use App\Models\Department;
use App\Models\Lecturer;
use App\Support\DepartmentReportQuery;
use Illuminate\Support\Facades\DB;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Livewire;

require_once __DIR__ . '/../Support/Fixtures.php';

/*
 | Lecturer dashboard: phase banner from evaluation_open (not dates), score
 | withholding below 5 respondents that the browser cannot switch off, own
 | data only, and the department average benchmark (same number as the KJ,
 | hidden until 3+ lecturers have scores).
 */

/** $n students evaluate $lecturer for the world's course, each answering question 1 with $score. */
function ldEvaluate(array $world, Lecturer $lecturer, int $n, int $score, string $prefix): void
{
    foreach (range(1, $n) as $i) {
        $student = qaStudent($world, "{$prefix}{$i}");
        qaEnrol($student, $lecturer, $world);

        DB::table('evaluation')->insert([
            'student_id' => $student->student_id, 'question_id' => 1,
            'course_id' => $world['course_id'], 'lecturer_id' => $lecturer->lecturer_id,
            'academic_sessions_id' => $world['session_id'], 'score' => $score,
        ]);
    }
}

beforeEach(function () {
    // Active session, evaluation_open = Y, results released by the admin
    // (the hidden state is covered by ResultsReleaseTest).
    $this->world = qaWorld(['results_released_at' => now()]);
    $this->me    = qaLecturer($this->world, '1454');
});

/* ------------------------------------------------------------- phase banner */

it('shows "open" when admin has opened evaluation', function () {
    qaEnrol(qaStudent($this->world, 'S1'), $this->me, $this->world);

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('Evaluation is open');
});

it('shows "not opened yet" when evaluation is off and nobody has evaluated — even if the semester has not ended', function () {
    // Old dashboard read the semester END DATE and said "OPEN" here.
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])
        ->update(['evaluation_open' => 'N', 'end_date' => now()->addMonths(3)]);
    qaEnrol(qaStudent($this->world, 'S1'), $this->me, $this->world);

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('Evaluation has not opened yet')
        ->assertDontSee('Evaluation is open');
});

it('shows "closed" when evaluation is off after students have evaluated', function () {
    ldEvaluate($this->world, $this->me, 2, 4, 'C');
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])
        ->update(['evaluation_open' => 'N']);

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('Evaluation is closed');
});

it('polls so admin open/close shows up without a reload', function () {
    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSeeHtml('wire:poll.60s.visible');
});

/* --------------------------------------------------------- score display */

// The 5-respondent minimum was replaced by the admin's results release
// (25 Nov 2026): once released, a course score shows from its first
// respondent, so small classes are not hidden for ever. Hidden sessions are
// covered by ResultsReleaseTest.
it('shows a released course score below 5 respondents', function () {
    ldEvaluate($this->world, $this->me, 3, 4, 'W'); // 4/5 → 48.00/60

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('48.00')
        ->assertDontSee('Score withheld');
});

it('shows the course score from 5 respondents', function () {
    ldEvaluate($this->world, $this->me, 5, 4, 'V');

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('48.00')
        ->assertDontSee('Score withheld');
});

it('does not let the browser lower the respondent threshold', function () {
    // Used to be `public int $minRespondents = 5` — settable from the browser,
    // which un-withheld scores built from one or two students.
    expect(fn () => Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->set('minRespondents', 0))
        ->toThrow(PublicPropertyNotFoundException::class);
});

it('does not let the browser choose whose data is shown', function () {
    expect(fn () => Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->set('lecturerId', 999))
        ->toThrow(PublicPropertyNotFoundException::class);
});

it('shows only the lecturer\'s own courses', function () {
    qaEnrol(qaStudent($this->world, 'S1'), $this->me, $this->world);

    $other    = qaLecturer($this->world, '2001');
    $courseId = DB::table('courses')->insertGetId(['course_code' => 'XOTH1001', 'course_name' => 'OTHER COURSE', 'credit_hours' => 3]);
    $student  = qaStudent($this->world, 'S2');
    DB::table('teaching_assignments')->insert(['lecturer_id' => $other->lecturer_id, 'course_id' => $courseId, 'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now()]);
    DB::table('student_lecturer_assignments')->insert(['student_id' => $student->student_id, 'lecturer_id' => $other->lecturer_id, 'course_id' => $courseId, 'academic_sessions_id' => $this->world['session_id']]);

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('PBIM3073')
        ->assertDontSee('XOTH1001');
});

/* ------------------------------------------------------ department average */

it('hides the department average until 3 lecturers have scores', function () {
    ldEvaluate($this->world, $this->me, 1, 4, 'A');
    ldEvaluate($this->world, qaLecturer($this->world, '1455'), 1, 3, 'B');

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('Shown once 3+ lecturers have scores');
});

it('shows the same department average the KJ sees, once 3 lecturers have scores', function () {
    ldEvaluate($this->world, $this->me, 1, 5, 'A');                          // 60.00
    ldEvaluate($this->world, qaLecturer($this->world, '1455'), 1, 4, 'B');   // 48.00
    ldEvaluate($this->world, qaLecturer($this->world, '1456'), 1, 3, 'C');   // 36.00

    $kj = DepartmentReportQuery::summary(
        DepartmentReportQuery::rows(Department::find($this->world['department_id']), $this->world['session_id'])->get()
    );

    expect($kj['average'])->toBe(48.0);

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('48.00')
        ->assertDontSee('Shown once 3+ lecturers have scores');
});

/* --------------------------------------------------------- no response target */

it('shows responses as a plain count, with no target', function () {
    // Stakeholders set no response-rate target (meeting, Nov 2026).
    ldEvaluate($this->world, $this->me, 2, 4, 'R');
    qaEnrol(qaStudent($this->world, 'R9'), $this->me, $this->world); // 2 of 3 evaluated

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('Responses so far')
        ->assertSee('2 of 3 students evaluated')
        ->assertDontSee('Courses below target')
        ->assertDontSee('below target')
        ->assertDontSee('target 70%');
});

it('shows my live average against the department while evaluation is open', function () {
    ldEvaluate($this->world, $this->me, 5, 5, 'A');                          // me: 60.00
    ldEvaluate($this->world, qaLecturer($this->world, '1455'), 1, 4, 'B');   // 48.00
    ldEvaluate($this->world, qaLecturer($this->world, '1456'), 1, 3, 'C');   // 36.00 → department 48.00

    Livewire::actingAs($this->me->user)
        ->test(LecturerDashboard::class)
        ->assertSee('My average · live')
        ->assertSee('60.00')
        ->assertSee('+12.00 vs department');
});

/* --------------------------------------------- department tagging still works */

it('still shows the department prompt to an untagged lecturer', function () {
    $untagged = qaLecturer($this->world, '3000', tagged: false);
    DB::table('lecturers')->where('lecturer_id', $untagged->lecturer_id)
        ->update(['faculty_id' => $this->world['faculty_id']]);

    Livewire::actingAs($untagged->user->fresh())
        ->test(LecturerDashboard::class)
        ->assertSee('Sila pilih jabatan anda');
});
