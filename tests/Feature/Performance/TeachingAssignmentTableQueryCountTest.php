<?php

use App\Livewire\Lecturer\TeachingAssignmentTable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Course, session and student count all come from joins / withCount in
 | TeachingAssignmentTable::datasource(). If a column ever reads a relation
 | per row instead, a page of 10 costs 10+ extra queries and this fails.
 */
it('renders a page of teaching assignments without N+1 queries', function () {
    $world    = qaWorld();
    $lecturer = qaLecturer($world);

    foreach (range(1, 10) as $i) {
        $courseId = DB::table('courses')->insertGetId([
            'course_code' => "QCT{$i}", 'course_name' => "Query Course {$i}", 'credit_hours' => 3,
        ]);

        DB::table('teaching_assignments')->insert([
            'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $courseId,
            'academic_sessions_id' => $world['session_id'], 'assigned_at' => now(),
        ]);
    }

    $this->actingAs($lecturer->user);

    assertQueriesBelow(15, function () {
        Livewire::test(TeachingAssignmentTable::class)
            ->assertSee('Query Course 10');
    });
});
