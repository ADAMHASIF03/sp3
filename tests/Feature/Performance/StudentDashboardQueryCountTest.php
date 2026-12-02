<?php

use App\Livewire\Student\StudentDashboard;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | The student dashboard counts per course (StudentCourseProgress): a fixed
 | handful of queries — student, session, enrolments, choices, evaluations —
 | however many courses and lecturers the student has. Every student opens it
 | in weeks 11–14, so it must never grow per course.
 */

it('renders the student dashboard without N+1 queries', function () {
    $world   = qaWorld(['student_selection' => true]);
    $student = qaStudent($world);

    foreach (range(1, 7) as $i) {
        $courseId = DB::table('courses')->insertGetId(['course_code' => "DQ{$i}000", 'course_name' => "COURSE {$i}", 'credit_hours' => 3]);
        $lecturer = qaLecturer($world, (string) (8100 + $i));

        DB::table('subject_enrollment')->insert(['student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $world['session_id']]);
        DB::table('student_lecturer_assignments')->insert([
            'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id,
            'course_id' => $courseId, 'academic_sessions_id' => $world['session_id'],
        ]);
    }

    assertQueriesBelow(12, function () use ($student) {
        Livewire::actingAs($student->user)->test(StudentDashboard::class)->assertSet('enrolledSubjects', 7);
    });
});
