<?php

use App\Livewire\Lecturer\TeachingAssignmentTable;
use App\Support\LecturerTeaching;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| Lecturer pages from 262: in a student-selection session a lecturer sees a
| course — in "My Teaching Assignments", on the dashboard and on "View
| results" — only once a student has chosen them. Being in the CLiC pool is
| not enough. Older sessions behave exactly as before.
|
| qaWorld(): course PBIM3073 in session 1271 / DD-FT.
*/

function ltPoolOnly(array $world, App\Models\Lecturer $lecturer): void
{
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'], 'assigned_at' => now(), 'source' => 'clic',
    ]);
}

function ltChosenBy(App\Models\Student $student, App\Models\Lecturer $lecturer, array $world): void
{
    DB::table('subject_enrollment')->insertOrIgnore([
        'student_id' => $student->student_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'],
    ]);

    DB::table('student_lecturer_assignments')->insert([
        'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id,
        'course_id' => $world['course_id'], 'academic_sessions_id' => $world['session_id'],
        'chosen_at' => now(), 'source' => 'pool',
    ]);
}

function ltResultsUrl(array $world): string
{
    return route('lecturer.subjectscore', ['course_id' => $world['course_id'], 'academic_sessions_id' => $world['session_id']]);
}

beforeEach(function () {
    $this->world    = qaWorld(['student_selection' => true]);
    $this->lecturer = qaLecturer($this->world, '1001');
    $this->student  = qaStudent($this->world, '2552001');

    ltPoolOnly($this->world, $this->lecturer);
});

/* --------------------------------------------- student-selection session */

it('hides a course the lecturer is only in the pool for', function () {
    Livewire::actingAs($this->lecturer->user)
        ->test(TeachingAssignmentTable::class)
        ->assertDontSee('PBIM3073');

    $this->actingAs($this->lecturer->user)->get(ltResultsUrl($this->world))->assertForbidden();
});

it('shows the course once a student chooses the lecturer', function () {
    ltChosenBy($this->student, $this->lecturer, $this->world);

    Livewire::actingAs($this->lecturer->user)
        ->test(TeachingAssignmentTable::class)
        ->assertSee('PBIM3073');

    $this->actingAs($this->lecturer->user)->get(ltResultsUrl($this->world))->assertOk();
});

it('does not show the course to another pool lecturer the student did not choose', function () {
    $other = qaLecturer($this->world, '1002');
    ltPoolOnly($this->world, $other);
    ltChosenBy($this->student, $this->lecturer, $this->world);

    Livewire::actingAs($other->user)
        ->test(TeachingAssignmentTable::class)
        ->assertDontSee('PBIM3073');

    $this->actingAs($other->user)->get(ltResultsUrl($this->world))->assertForbidden();
});

it('explains on the dashboard why there are no courses yet', function () {
    $this->actingAs($this->lecturer->user)
        ->get(route('lecturer.dashboard'))
        ->assertOk()
        ->assertSee('No students have chosen you yet');
});

/* ------------------------------------------------- older sessions unchanged */

it('keeps the teaching-assignment rule for sessions before student selection', function () {
    DB::table('academic_sessions')
        ->where('academic_sessions_id', $this->world['session_id'])
        ->update(['student_selection' => false]);

    Livewire::actingAs($this->lecturer->user)
        ->test(TeachingAssignmentTable::class)
        ->assertSee('PBIM3073');

    $this->actingAs($this->lecturer->user)->get(ltResultsUrl($this->world))->assertOk();

    expect(LecturerTeaching::teaches($this->lecturer->lecturer_id, $this->world['course_id'], $this->world['session_id']))->toBeTrue();
});
