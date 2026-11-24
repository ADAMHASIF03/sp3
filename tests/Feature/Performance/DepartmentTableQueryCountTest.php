<?php

use App\Livewire\Admin\Department\DepartmentTable;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | The HOD column reads head -> user for every row. Without the eager load in
 | DepartmentTable::datasource() that is two queries per department, so one
 | page of 10 would cost 20+ on top of the base queries. The budget below only
 | holds if the eager load does.
 */
it('renders a page of departments with HODs without N+1 queries', function () {
    $admin   = qaUser('Admin');
    $faculty = Faculty::create(['faculty_code' => 'FQC', 'faculty_name' => 'Fakulti Query Count']);

    foreach (range(1, 10) as $i) {
        $department = Department::create([
            'faculty_id' => $faculty->faculty_id,
            'code'       => "QC{$i}",
            'name'       => "Jabatan Query {$i}",
        ]);

        $lecturer = Lecturer::create([
            'staff_number'  => "QC{$i}",
            'users_id'      => qaUser('Lecturer')->id,
            'faculty_id'    => $faculty->faculty_id,
            'department_id' => $department->department_id,
        ]);

        $department->head_lecturer_id = $lecturer->lecturer_id;
        $department->save();
    }

    $this->actingAs($admin);

    assertQueriesBelow(15, function () {
        // One page (default 10 per page) holds all ten departments.
        Livewire::test(DepartmentTable::class)
            ->assertSee('Jabatan Query 10');
    });
});
