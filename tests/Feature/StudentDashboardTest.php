<?php

use App\Livewire\Student\EvaluateList;
use App\Livewire\Student\StudentDashboard;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../Support/Fixtures.php';

/*
| Student dashboard progress (UAT, 1 Dec 2026).
|
| The dashboard used to count chosen lecturers, not courses: a student who chose
| and evaluated one lecturer in one of seven courses saw "All evaluations
| complete" at 100%. It now counts per course, with the same states as the
| Courses to Evaluate page (App\Support\StudentCourseProgress), so the two
| pages always agree.
|
| qaWorld(): course PBIM3073 in session 1271 / DD-FT, open for evaluation.
*/

beforeEach(function () {
    $this->world    = qaWorld(['student_selection' => true]);
    $this->student  = qaStudent($this->world, '2552001');
    $this->lecturer = qaLecturer($this->world, '1001');

    // Course A = the world's course; course B = a second course.
    $this->courseA = $this->world['course_id'];
    $this->courseB = DB::table('courses')->insertGetId(['course_code' => 'TBMM3093', 'course_name' => 'AUDIO AND VIDEO EDITING', 'credit_hours' => 3]);

    foreach ([$this->courseA, $this->courseB] as $courseId) {
        DB::table('subject_enrollment')->insert([
            'student_id' => $this->student->student_id, 'course_id' => $courseId,
            'academic_sessions_id' => $this->world['session_id'],
        ]);
    }
});

function dashChoose(int $courseId): void
{
    DB::table('student_lecturer_assignments')->insert([
        'student_id' => test()->student->student_id, 'lecturer_id' => test()->lecturer->lecturer_id,
        'course_id' => $courseId, 'academic_sessions_id' => test()->world['session_id'],
        'source' => 'pool', 'chosen_at' => now(),
    ]);
}

function dashEvaluate(int $courseId): void
{
    DB::table('evaluation')->insert([
        'student_id' => test()->student->student_id, 'question_id' => 1, 'course_id' => $courseId,
        'lecturer_id' => test()->lecturer->lecturer_id, 'academic_sessions_id' => test()->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);
}

function dashboard()
{
    return Livewire::actingAs(test()->student->user)->test(StudentDashboard::class);
}

it('does not say "all complete" while a course has no lecturer chosen', function () {
    // The UAT case: one course chosen and evaluated, the other untouched.
    dashChoose($this->courseA);
    dashEvaluate($this->courseA);

    dashboard()
        ->assertDontSeeText('All evaluations complete')
        ->assertSeeText('Choose lecturers for 1 course')
        ->assertSet('enrolledSubjects', 2)
        ->assertSet('coursesDone', 1)
        ->assertSet('pendingCourses', 1)
        ->assertSet('evaluationProgress', 50.0);
});

it('says how many courses are still to evaluate once lecturers are chosen', function () {
    dashChoose($this->courseA);
    dashChoose($this->courseB);
    dashEvaluate($this->courseA);

    dashboard()
        ->assertSeeText('1 course still to evaluate')
        ->assertDontSeeText('All evaluations complete')
        ->assertSet('coursesDone', 1);
});

it('says all evaluations are complete only when every course is done', function () {
    foreach ([$this->courseA, $this->courseB] as $courseId) {
        dashChoose($courseId);
        dashEvaluate($courseId);
    }

    dashboard()
        ->assertSeeText('All evaluations complete')
        ->assertSet('pendingCourses', 0)
        ->assertSet('evaluationProgress', 100.0);
});

it('says it is waiting for lecturers when an older session has none assigned', function () {
    // Not a student-selection session: the student cannot choose, so the
    // course waits on upstream data — not "complete", and not the student's job.
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['student_selection' => false]);
    dashChoose($this->courseA);
    dashEvaluate($this->courseA);

    dashboard()
        ->assertSeeText('Waiting for lecturers to be assigned')
        ->assertDontSeeText('All evaluations complete')
        ->assertSet('pendingCourses', 0);
});

it('counts the same courses as done as the Courses to Evaluate page', function () {
    dashChoose($this->courseA);
    dashEvaluate($this->courseA);
    dashChoose($this->courseB);

    $listDone = Livewire::actingAs($this->student->user)->test(EvaluateList::class)->viewData('doneCount');

    dashboard()->assertSet('coursesDone', $listDone);
});
