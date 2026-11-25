<?php

use App\Livewire\Lecturer\LecturerDashboard;
use App\Models\Department;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/Fixtures.php';

/*
 | A lecturer cannot move their own results to another HOD (audit F6, 25 Nov 2026).
 |
 | ASVS 5.0.0 8.2.3 / 8.1.2: field-level write access depends on the object's
 | state. For an active session the HOD report follows the lecturer's CURRENT
 | department, and the department is only frozen onto the rows when the next
 | session is activated. Re-tagging was locked only while the evaluation window
 | was open, so after it closed a lecturer could move that session's results
 | to a different HOD. It is now locked from the first evaluation of an active
 | session until that session is closed. First-time tagging and changes before
 | any result exists are unchanged.
 */

beforeEach(function () {
    // Active session, evaluation window already CLOSED.
    $this->world = qaWorld(['evaluation_open' => 'N']);

    $this->other = Department::create([
        'faculty_id' => $this->world['faculty_id'], 'code' => 'JPB', 'name' => 'JABATAN LAIN',
    ]);

    $this->lecturer = qaLecturer($this->world)->load('user');

    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->lecturer->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(),
    ]);
});

function rtEvaluate(array $world, Lecturer $lecturer): void
{
    $student = qaStudent($world, strtoupper(uniqid('R')));

    DB::table('evaluation')->insert([
        'student_id' => $student->student_id, 'question_id' => 1, 'course_id' => $world['course_id'],
        'lecturer_id' => $lecturer->lecturer_id, 'academic_sessions_id' => $world['session_id'],
        'score' => 2, 'evaluated_at' => now(),
    ]);
}

function rtMove(object $t)
{
    return Livewire::actingAs($t->lecturer->user)
        ->test(LecturerDashboard::class)
        ->set('departmentId', (string) $t->other->department_id)
        ->call('saveDepartment');
}

it('blocks re-tagging once the active session has results, even with the window closed', function () {
    rtEvaluate($this->world, $this->lecturer);

    rtMove($this);

    expect($this->lecturer->fresh()->department_id)->toBe($this->world['department_id']);
});

it('keeps the original HOD able to see those results', function () {
    rtEvaluate($this->world, $this->lecturer);

    rtMove($this);

    $inOriginal = Teaching_Assigment::query()
        ->inDepartment($this->world['department_id'])
        ->where('teaching_assignments.lecturer_id', $this->lecturer->lecturer_id)
        ->exists();

    expect($inOriginal)->toBeTrue();
});

it('still allows a change before any result exists in the active session', function () {
    rtMove($this);

    expect($this->lecturer->fresh()->department_id)->toBe($this->other->department_id);
});

it('still allows a change once the session with results is closed', function () {
    rtEvaluate($this->world, $this->lecturer);
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['status' => 'N']);

    rtMove($this);

    expect($this->lecturer->fresh()->department_id)->toBe($this->other->department_id);
});
