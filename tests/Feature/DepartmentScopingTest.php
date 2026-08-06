<?php

use App\Models\Faculty;
use App\Models\Department;
use App\Models\User;
use App\Models\Lecturer;

it('shows a KJ only lecturers in their own department', function () {
    $faculty = Faculty::create([
        'faculty_code' => 'FEPP',
        'faculty_name' => 'Fakulti Ekonomi',
    ]);

    $jpa = Department::create([
        'faculty_id' => $faculty->faculty_id,
        'code'       => 'JPA',
        'name'       => 'Jabatan Perakaunan',
    ]);

    $jek = Department::create([
        'faculty_id' => $faculty->faculty_id,
        'code'       => 'JEK',
        'name'       => 'Jabatan Ekonomi',
    ]);

    $makeLecturer = function (string $staffNo, Department $dept, bool $isHead = false) {
        $user = User::create([
            'name'     => "Lecturer {$staffNo}",
            'email'    => null,
            'role'     => 'Lecturer',
            'password' => null,
        ]);

        return Lecturer::create([
            'staff_number'                => $staffNo,
            'users_id'                    => $user->id,
            'department_id'               => $dept->department_id,
            'can_view_department_reports' => $isHead,
        ]);
    };

    $head    = $makeLecturer('JPA001', $jpa, isHead: true);
    $peer    = $makeLecturer('JPA002', $jpa);
    $outsider = $makeLecturer('JEK001', $jek);

    $visible = Lecturer::visibleTo($head)->pluck('lecturer_id');

    expect($visible)->toContain($head->lecturer_id)
        ->and($visible)->toContain($peer->lecturer_id)
        ->and($visible)->not->toContain($outsider->lecturer_id);
});


it('shows nothing to a KJ with no department assigned', function () {
    $faculty = Faculty::create([
        'faculty_code' => 'FEPP',
        'faculty_name' => 'Fakulti Ekonomi',
    ]);

    $jpa = Department::create([
        'faculty_id' => $faculty->faculty_id,
        'code'       => 'JPA',
        'name'       => 'Jabatan Perakaunan',
    ]);

    $makeLecturer = function (string $staffNo, ?Department $dept, bool $isHead = false) {
        $user = User::create([
            'name'     => "Lecturer {$staffNo}",
            'email'    => null,
            'role'     => 'Lecturer',
            'password' => null,
        ]);

        return Lecturer::create([
            'staff_number'                => $staffNo,
            'users_id'                    => $user->id,
            'department_id'               => $dept?->department_id,
            'can_view_department_reports' => $isHead,
        ]);
    };

    // A head who was never assigned a department
    $orphanHead = $makeLecturer('ORPH01', null, isHead: true);

    // Other lecturers, some also without a department
    $makeLecturer('JPA002', $jpa);
    $makeLecturer('ORPH02', null);

    expect(Lecturer::visibleTo($orphanHead)->count())->toBe(0);
});

it('shows nothing to a lecturer without report access', function () {
    $faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $jpa = Department::create(['faculty_id' => $faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);

    $user = User::create(['name' => 'Plain Lecturer', 'email' => null, 'role' => 'Lecturer', 'password' => null]);

    $plain = Lecturer::create([
        'staff_number'                => 'PLN001',
        'users_id'                    => $user->id,
        'department_id'               => $jpa->department_id,
        'can_view_department_reports' => false,
    ]);

    expect(Lecturer::visibleTo($plain)->count())->toBe(0);
});
