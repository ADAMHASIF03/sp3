<?php

use App\Livewire\Lecturer\TeachingAssignmentTable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | TeachingAssignmentTable (PowerGrid) is its own Livewire endpoint. It must
 | only ever show the logged-in lecturer's own teaching assignments, whatever
 | the browser sends in search, filters or sort.
 */

beforeEach(function () {
    $this->world = qaWorld();

    // Lecturer A teaches the world's course (PEDAGOGI) to two students.
    $this->mine = qaLecturer($this->world, '1454');
    qaEnrol(qaStudent($this->world, '23BE001'), $this->mine, $this->world);
    qaEnrol(qaStudent($this->world, '23BE002'), $this->mine, $this->world);

    // Lecturer B teaches a different course in a different (inactive) session.
    $this->other = qaLecturer($this->world, '2001');

    $this->otherCourseId = DB::table('courses')->insertGetId([
        'course_code' => 'XOTH1001', 'course_name' => 'OTHER LECTURER COURSE', 'credit_hours' => 3,
    ]);

    $this->otherSessionId = DB::table('academic_sessions')->insertGetId([
        'session_code' => '1261', 'academic_year' => '2025/2026', 'term' => 2,
        'programme_type_id' => $this->world['type_id'], 'status' => 'N', 'evaluation_open' => 'N',
    ]);

    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->other->lecturer_id, 'course_id' => $this->otherCourseId,
        'academic_sessions_id' => $this->otherSessionId, 'assigned_at' => now(),
    ]);
});

it('forbids non-lecturers from loading the teaching assignment table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(TeachingAssignmentTable::class)
        ->assertForbidden();
})->with(['Admin', 'Student']);

it('shows only the logged-in lecturer\'s own assignments', function () {
    Livewire::actingAs($this->mine->user)
        ->test(TeachingAssignmentTable::class)
        ->assertSee('PEDAGOGI')
        ->assertSee('PBIM3073')
        ->assertDontSee('OTHER LECTURER COURSE')
        ->assertDontSee('XOTH1001');
});

it('does not leak another lecturer\'s rows through the session filter', function () {
    // The other lecturer's session id, sent from the browser.
    Livewire::actingAs($this->mine->user)
        ->test(TeachingAssignmentTable::class)
        ->set('filters', ['session_label' => ['type' => 'select', 'value' => $this->otherSessionId]])
        ->assertDontSee('OTHER LECTURER COURSE')
        ->assertDontSee('PEDAGOGI');
});

it('does not leak another lecturer\'s rows through search', function () {
    Livewire::actingAs($this->mine->user)
        ->test(TeachingAssignmentTable::class)
        ->set('search', 'XOTH')
        ->assertDontSee('OTHER LECTURER COURSE');
});

it('filters by session status and ignores junk status values', function () {
    Livewire::actingAs($this->mine->user)
        ->test(TeachingAssignmentTable::class)
        ->set('filters', ['status_badge' => ['type' => 'select', 'value' => 'N']])
        ->assertDontSee('PEDAGOGI')
        ->set('filters', ['status_badge' => ['type' => 'select', 'value' => "Y' OR 1=1"]])
        ->assertSee('PEDAGOGI')
        ->assertDontSee('OTHER LECTURER COURSE');
});

it('only offers the lecturer\'s own sessions in the session filter', function () {
    Livewire::actingAs($this->mine->user)
        ->test(TeachingAssignmentTable::class)
        ->assertDontSee('Semester 2, 2025/2026');
});

it('does not show a student count or expandable rows', function () {
    // The lecturer sees student numbers on "View results", not in the list.
    Livewire::actingAs($this->mine->user)
        ->test(TeachingAssignmentTable::class)
        ->assertDontSee('2 students')
        ->assertDontSeeHtml('responsive-row-expand-container');
});
