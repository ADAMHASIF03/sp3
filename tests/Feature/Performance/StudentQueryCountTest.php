<?php

use App\Livewire\Admin\Student\StudentShow;
use App\Livewire\Admin\Student\StudentTable;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | The old student list called helper methods per row from Blade; the new
 | table joins the user, eager-loads programme + faculty and counts this
 | session's subjects with withCount. The student page aggregates its courses
 | and lecturers in one query. Neither grows with the number of rows.
 */

it('renders a page of students without N+1 queries', function () {
    $world = qaWorld();

    foreach (range(1, 10) as $i) {
        $user = qaUser('Student');
        $user->forceFill(['name' => sprintf('AAA Query Student %02d', $i)])->save();

        $student = Student::create(['matric_number' => sprintf('23QC%03d', $i), 'users_id' => $user->id, 'programme_id' => $world['programme_id']]);

        DB::table('subject_enrollment')->insert([
            'student_id' => $student->student_id, 'course_id' => $world['course_id'], 'academic_sessions_id' => $world['session_id'],
        ]);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () {
        Livewire::test(StudentTable::class)->assertSee('AAA Query Student 10');
    });
});

it('renders a student page without N+1 queries', function () {
    $world   = qaWorld();
    $student = qaStudent($world);

    foreach (range(1, 6) as $i) {
        $courseId = DB::table('courses')->insertGetId(['course_code' => "QC{$i}000", 'course_name' => "COURSE {$i}", 'credit_hours' => 3]);
        $lecturer = qaLecturer($world, (string) (8000 + $i));

        DB::table('subject_enrollment')->insert(['student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $world['session_id']]);
        DB::table('student_lecturer_assignments')->insert([
            'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id,
            'course_id' => $courseId, 'academic_sessions_id' => $world['session_id'],
        ]);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () use ($student) {
        Livewire::test(StudentShow::class, ['student' => $student])->assertSee('QC6000');
    });
});
