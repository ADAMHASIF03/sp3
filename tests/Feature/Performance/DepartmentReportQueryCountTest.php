<?php

use App\Livewire\Lecturer\DepartmentReportList;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('does not N+1 on the department report list', function () {
    $faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $dept    = Department::create(['faculty_id' => $faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
    $session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'ACT',
        'status' => 'Y', 'evaluation_open' => 'N',
    ]);

    $makeLecturer = function () use ($faculty, $dept) {
        $user = User::create(['name' => 'L ' . uniqid(), 'email' => uniqid() . '@t.local', 'password' => 'x']);
        $user->forceFill(['role' => 'Lecturer'])->save();

        Lecturer::create([
            'staff_number'  => uniqid('S'),
            'users_id'      => $user->id,
            'faculty_id'    => $faculty->faculty_id,
            'department_id' => $dept->department_id,
        ]);

        return $user->fresh();
    };

    $head = $makeLecturer();
    DB::table('departments')->where('department_id', $dept->department_id)
        ->update(['head_lecturer_id' => $head->lecturer->lecturer_id]);

    // 40 lecturers × 1 course each — more than one page.
    for ($i = 0; $i < 40; $i++) {
        $course = Course::create(['course_code' => "C{$i}", 'course_name' => "Course {$i}", 'credit_hours' => 3]);

        Teaching_Assigment::create([
            'lecturer_id'          => $makeLecturer()->lecturer->lecturer_id,
            'course_id'            => $course->course_id,
            'academic_sessions_id' => $session->academic_sessions_id,
        ]);
    }

    assertQueriesBelow(25, function () use ($head) {
        Livewire::actingAs($head)->test(DepartmentReportList::class)->assertOk();
    });
});
