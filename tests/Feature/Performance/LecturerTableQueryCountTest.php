<?php

use App\Livewire\Admin\Lecturer\LecturerTable;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\ProgrammeType;
use App\Models\Teaching_Assigment;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | The old lecturer page called helper methods per row from Blade (counts,
 | subjects, canDelete): 3–5 queries for every lecturer on the page.
 | LecturerTable joins the user, eager-loads faculty / department / headed
 | department and counts this session's subjects with withCount, so a page
 | of 10 costs the same handful of queries as a page of 1.
 */

it('renders a page of lecturers without N+1 queries', function () {
    $type    = ProgrammeType::create(['name' => 'DIPLOMA']);
    $session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'QC1',
        'status' => 'Y', 'evaluation_open' => 'N', 'programme_type_id' => $type->id,
    ]);

    $faculty    = Faculty::create(['faculty_code' => 'FQC', 'faculty_name' => 'Fakulti Query Count']);
    $department = Department::create(['faculty_id' => $faculty->faculty_id, 'code' => 'JQC', 'name' => 'Jabatan Query Count']);

    $lecturers = collect(range(1, 10))->map(function (int $i) use ($faculty, $department, $session) {
        $user = qaUser('Lecturer');
        $user->forceFill(['name' => sprintf('AAA Query Lecturer %02d', $i)])->save();

        $lecturer = Lecturer::create([
            'staff_number' => (string) (9000 + $i), 'users_id' => $user->id,
            'faculty_id' => $faculty->faculty_id, 'department_id' => $department->department_id,
        ]);

        Teaching_Assigment::create(['lecturer_id' => $lecturer->lecturer_id, 'academic_sessions_id' => $session->academic_sessions_id]);

        return $lecturer;
    });

    $department->forceFill(['head_lecturer_id' => $lecturers->first()->lecturer_id])->save();

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () {
        Livewire::test(LecturerTable::class)->assertSee('AAA Query Lecturer 10');
    });
});
