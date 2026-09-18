<?php

use App\Livewire\Admin\AcademicSession\AcademicSessionList;
use App\Livewire\Admin\Lecturer\LecturerList;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\ProgrammeType;
use App\Models\Teaching_Assigment;
use App\Models\User;
use App\Support\DepartmentTagging;
use Livewire\Livewire;

function toggleMakeUser(string $role, ?int $facultyId = null, ?int $departmentId = null): User
{
    $user = User::create(['name' => "{$role} " . uniqid(), 'email' => uniqid() . '@t.local', 'password' => 'x']);
    $user->forceFill(['role' => $role])->save();

    if ($role === 'Lecturer') {
        Lecturer::create([
            'staff_number'  => uniqid('S'),
            'users_id'      => $user->id,
            'faculty_id'    => $facultyId,
            'department_id' => $departmentId,
        ]);
    }

    return $user->fresh();
}

beforeEach(function () {
    $this->admin   = toggleMakeUser('Admin');
    $this->faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->jpa     = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
});

/* ---------- regression: session page crashed on pluck(DB::raw(...)) ---------- */

it('counts untagged teaching lecturers per session', function () {
    $type = ProgrammeType::create(['name' => 'Ijazah Sarjana Muda']);
    $s1 = AcademicSession::create(['academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'A', 'status' => 'Y', 'evaluation_open' => 'N', 'programme_type_id' => $type->id]);
    $s2 = AcademicSession::create(['academic_year' => '2026/2027', 'term' => 2, 'session_code' => 'B', 'status' => 'Y', 'evaluation_open' => 'N', 'programme_type_id' => $type->id]);

    $u1 = toggleMakeUser('Lecturer', $this->faculty->faculty_id);
    $u2 = toggleMakeUser('Lecturer', $this->faculty->faculty_id);
    $t  = toggleMakeUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);

    foreach ([$u1, $u2, $t] as $u) {
        Teaching_Assigment::create(['lecturer_id' => $u->lecturer->lecturer_id, 'academic_sessions_id' => $s1->academic_sessions_id]);
    }
    Teaching_Assigment::create(['lecturer_id' => $u1->lecturer->lecturer_id, 'academic_sessions_id' => $s2->academic_sessions_id]);

    $counts = DepartmentTagging::untaggedTeachingCountBySession([$s1->academic_sessions_id, $s2->academic_sessions_id]);

    expect($counts[$s1->academic_sessions_id])->toBe(2)
        ->and($counts[$s2->academic_sessions_id])->toBe(1);
});

it('renders the academic session page with untagged lecturers present', function () {
    $type = ProgrammeType::create(['name' => 'Diploma']);
    $s = AcademicSession::create(['academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'D', 'status' => 'Y', 'evaluation_open' => 'Y', 'programme_type_id' => $type->id]);
    $u = toggleMakeUser('Lecturer', $this->faculty->faculty_id);
    Teaching_Assigment::create(['lecturer_id' => $u->lecturer->lecturer_id, 'academic_sessions_id' => $s->academic_sessions_id]);

    Livewire::actingAs($this->admin)->test(AcademicSessionList::class)->assertOk();
});

/* ---------- Department Report Access toggle ---------- */

it('turns department report access on by making the lecturer HOD of their department', function () {
    $lecturer = toggleMakeUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('toggleDepartmentReports', $lecturer->lecturer->lecturer_id);

    expect($this->jpa->fresh()->head_lecturer_id)->toBe($lecturer->lecturer->lecturer_id)
        ->and($lecturer->fresh()->isDepartmentHead())->toBeTrue();
});

it('turns department report access off', function () {
    $lecturer = toggleMakeUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);
    $this->jpa->forceFill(['head_lecturer_id' => $lecturer->lecturer->lecturer_id])->save();

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('toggleDepartmentReports', $lecturer->lecturer->lecturer_id);

    expect($this->jpa->fresh()->head_lecturer_id)->toBeNull();
});

it('replaces the existing HOD when access is given to another lecturer in the department', function () {
    $old = toggleMakeUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);
    $new = toggleMakeUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);
    $this->jpa->forceFill(['head_lecturer_id' => $old->lecturer->lecturer_id])->save();

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('toggleDepartmentReports', $new->lecturer->lecturer_id);

    expect($this->jpa->fresh()->head_lecturer_id)->toBe($new->lecturer->lecturer_id)
        ->and($old->fresh()->isDepartmentHead())->toBeFalse();
});

it('does not grant access to a lecturer with no department', function () {
    $lecturer = toggleMakeUser('Lecturer', $this->faculty->faculty_id);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('toggleDepartmentReports', $lecturer->lecturer->lecturer_id);

    expect(Department::whereNotNull('head_lecturer_id')->count())->toBe(0);
});

it('forbids a non-admin from toggling department report access', function () {
    $lecturer = toggleMakeUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);

    Livewire::actingAs($lecturer)
        ->test(LecturerList::class)
        ->call('toggleDepartmentReports', $lecturer->lecturer->lecturer_id)
        ->assertForbidden();

    expect($this->jpa->fresh()->head_lecturer_id)->toBeNull();
});
