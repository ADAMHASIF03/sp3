<?php

use App\Livewire\Student\AddEvaluation;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| Before submitting, the student confirms WHO and WHICH course they are
| evaluating, because an evaluation cannot be changed or removed afterwards.
| The dialog is browser-side; every server check in submitEvaluation() still
| runs, so skipping the dialog gains nothing.
*/

beforeEach(function () {
    $this->world    = qaWorld(['student_selection' => true]);
    $this->student  = qaStudent($this->world, '2552001');
    $this->lecturer = qaLecturer($this->world, '1001');
    $this->lecturer->user->forceFill(['name' => 'DR CONFIRM ME'])->save();

    qaEnrol($this->student, $this->lecturer, $this->world);
});

function ecEvaluationPage()
{
    return Livewire::actingAs(test()->student->user)->test(AddEvaluation::class, [
        'course_id'            => test()->world['course_id'],
        'academic_sessions_id' => test()->world['session_id'],
        'lecturer_id'          => test()->lecturer->lecturer_id,
    ]);
}

it('asks the student to confirm the lecturer and course before submitting', function () {
    ecEvaluationPage()
        ->assertSee('Submit your evaluation?')
        ->assertSee('DR CONFIRM ME')
        ->assertSee('PBIM3073')
        ->assertSee('You cannot change or delete an evaluation after you submit it.');
});

it('offers a way to change lecturers in a student-selection session', function () {
    ecEvaluationPage()
        ->assertSee(route('student.chooselecturers', ['course_id' => $this->world['course_id']]), false);
});

it('does not offer it in an older session', function () {
    DB::table('academic_sessions')
        ->where('academic_sessions_id', $this->world['session_id'])
        ->update(['student_selection' => false]);

    ecEvaluationPage()
        ->assertSee('Submit your evaluation?')
        ->assertDontSee(route('student.chooselecturers', ['course_id' => $this->world['course_id']]), false);
});
