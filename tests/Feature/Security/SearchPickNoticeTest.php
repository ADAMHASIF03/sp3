<?php

use App\Livewire\Lecturer\LecturerDashboard;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/Fixtures.php';

/*
 | "Is a course below not yours?" banner (audit F2, option A, 25 Nov 2026).
 |
 | Students choose their own lecturers, and CLiC does not say who teaches
 | which group, so a course can be listed under a lecturer by mistake. Nothing
 | is blocked: the dashboard asks the lecturer to contact the administrator
 | (Help Desk) if a listed course is not theirs.
 */

beforeEach(function () {
    $this->world = qaWorld(['student_selection' => true]);
    $this->teacher = qaLecturer($this->world, '1454')->load('user');
});

it('asks the lecturer to contact the administrator about a course that is not theirs', function () {
    qaEnrol(qaStudent($this->world, 'S1'), $this->teacher, $this->world);

    Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class)
        ->assertSee('Is a course below not yours?')
        ->assertSee(route('lecturer.help.contact'));
});

it('shows no banner when the lecturer has no courses in the session', function () {
    // In the session's lecturer pool, but no student has chosen them yet.
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->teacher->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(),
    ]);

    Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class)
        ->assertDontSee('Is a course below not yours?');
});
