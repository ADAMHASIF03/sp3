<?php

use App\Livewire\Lecturer\LecturerDashboard;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function makeFacultyWithDepartments(string $code): array
{
    $faculty = Faculty::create(['faculty_code' => $code, 'faculty_name' => "Fakulti {$code}"]);

    $a = Department::create(['faculty_id' => $faculty->faculty_id, 'code' => "{$code}-A", 'name' => "Jabatan {$code} A"]);
    $b = Department::create(['faculty_id' => $faculty->faculty_id, 'code' => "{$code}-B", 'name' => "Jabatan {$code} B"]);

    return [$faculty, $a, $b];
}

function makeLecturerUser(?int $facultyId, ?int $departmentId = null): User
{
    $user = User::create(['name' => 'Lecturer ' . uniqid(), 'email' => uniqid() . '@test.local', 'password' => 'secret']);
    $user->forceFill(['role' => 'Lecturer'])->save();

    Lecturer::create([
        'staff_number'  => uniqid('S'),
        'users_id'      => $user->id,
        'faculty_id'    => $facultyId,
        'department_id' => $departmentId,
    ]);

    return $user->fresh();
}

it('redirects an untagged lecturer to the dashboard to choose a department', function () {
    [$faculty] = makeFacultyWithDepartments('FA');
    $user = makeLecturerUser($faculty->faculty_id);

    $this->actingAs($user)
        ->get(route('lecturer.teaching-assignment'))
        ->assertRedirect(route('lecturer.dashboard'));

    $this->actingAs($user)
        ->get(route('lecturer.dashboard'))
        ->assertOk()
        ->assertSee('Sila pilih jabatan anda');
});

it('does not trap a lecturer who has no faculty', function () {
    $user = makeLecturerUser(null);

    $response = $this->actingAs($user)->get(route('lecturer.teaching-assignment'));

    expect($response->headers->get('Location'))->not->toBe(route('lecturer.dashboard'));
});

it('lets a lecturer tag a department in their own faculty', function () {
    [$faculty, $deptA] = makeFacultyWithDepartments('FA');
    $user = makeLecturerUser($faculty->faculty_id);

    Livewire::actingAs($user)
        ->test(LecturerDashboard::class)
        ->set('departmentId', $deptA->department_id)
        ->call('saveDepartment')
        ->assertHasNoErrors();

    $lecturer = $user->lecturer->fresh();

    expect($lecturer->department_id)->toBe($deptA->department_id)
        ->and($lecturer->department_tagged_by)->toBe('self')
        ->and($lecturer->department_tagged_at)->not->toBeNull();
});

it('rejects a department from another faculty', function () {
    [$ownFaculty]              = makeFacultyWithDepartments('FA');
    [, $foreignDept]           = makeFacultyWithDepartments('FB');
    $user = makeLecturerUser($ownFaculty->faculty_id);

    Livewire::actingAs($user)
        ->test(LecturerDashboard::class)
        ->set('departmentId', $foreignDept->department_id)
        ->call('saveDepartment')
        ->assertHasErrors(['departmentId' => 'exists']);

    expect($user->lecturer->fresh()->department_id)->toBeNull();
});

it('locks department changes while evaluation is open for the lecturer\'s courses', function () {
    [$faculty, $deptA, $deptB] = makeFacultyWithDepartments('FA');
    $user = makeLecturerUser($faculty->faculty_id, $deptA->department_id);

    $session = AcademicSession::create([
        'academic_year'   => '2026/2027',
        'term'            => 1,
        'session_code'    => 'T-OPEN',
        'status'          => 'Y',
        'evaluation_open' => 'Y',
    ]);

    Teaching_Assigment::create([
        'lecturer_id'          => $user->lecturer->lecturer_id,
        'academic_sessions_id' => $session->academic_sessions_id,
    ]);

    Livewire::actingAs($user)
        ->test(LecturerDashboard::class)
        ->set('departmentId', $deptB->department_id)
        ->call('saveDepartment');

    expect($user->lecturer->fresh()->department_id)->toBe($deptA->department_id);
});

it('does not let an appointed HOD change their own department', function () {
    [$faculty, $deptA, $deptB] = makeFacultyWithDepartments('FA');
    $user = makeLecturerUser($faculty->faculty_id, $deptA->department_id);

    DB::table('departments')
        ->where('department_id', $deptA->department_id)
        ->update(['head_lecturer_id' => $user->lecturer->lecturer_id]);

    Livewire::actingAs($user)
        ->test(LecturerDashboard::class)
        ->set('departmentId', $deptB->department_id)
        ->call('saveDepartment');

    expect($user->lecturer->fresh()->department_id)->toBe($deptA->department_id);
});

it('does not allow head_lecturer_id or tagging audit fields to be mass-assigned', function () {
    [$faculty, $deptA] = makeFacultyWithDepartments('FA');

    $dept = new Department(['faculty_id' => $faculty->faculty_id, 'code' => 'X', 'name' => 'X', 'head_lecturer_id' => 999]);
    $lect = new Lecturer(['department_tagged_by' => 'admin', 'department_tagged_at' => now()]);

    expect($dept->head_lecturer_id)->toBeNull()
        ->and($lect->department_tagged_by)->toBeNull()
        ->and($lect->department_tagged_at)->toBeNull();
});
