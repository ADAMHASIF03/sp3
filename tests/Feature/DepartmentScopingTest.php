<?php

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
 * Teaching_Assigment::scopeInDepartment()
 *   active session → lecturer's CURRENT department
 *   closed session → department SAVED on the teaching_assignments row
 */

function scopingLecturer(int $facultyId, ?int $departmentId): Lecturer
{
    $user = User::create(['name' => 'L ' . uniqid(), 'email' => uniqid() . '@t.local', 'password' => 'x']);
    $user->forceFill(['role' => 'Lecturer'])->save();

    return Lecturer::create([
        'staff_number'  => uniqid('S'),
        'users_id'      => $user->id,
        'faculty_id'    => $facultyId,
        'department_id' => $departmentId,
    ]);
}

function scopingSession(string $code, string $status): AcademicSession
{
    return AcademicSession::create([
        'academic_year'   => '2026/2027',
        'term'            => 1,
        'session_code'    => $code,
        'status'          => $status,
        'evaluation_open' => 'N',
    ]);
}

beforeEach(function () {
    $this->faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->jpa = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
    $this->jek = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JEK', 'name' => 'Jabatan Ekonomi']);
});

it('uses the lecturer\'s current department for the active session', function () {
    $active = scopingSession('ACT', 'Y');

    $inJpa = scopingLecturer($this->faculty->faculty_id, $this->jpa->department_id);
    $inJek = scopingLecturer($this->faculty->faculty_id, $this->jek->department_id);

    $a = Teaching_Assigment::create(['lecturer_id' => $inJpa->lecturer_id, 'academic_sessions_id' => $active->academic_sessions_id]);
    $b = Teaching_Assigment::create(['lecturer_id' => $inJek->lecturer_id, 'academic_sessions_id' => $active->academic_sessions_id]);

    $ids = Teaching_Assigment::inDepartment($this->jpa->department_id)->pluck('id');

    expect($ids)->toContain($a->id)->not->toContain($b->id);
});

it('uses the saved department for a closed session, even after the lecturer moves', function () {
    $closed = scopingSession('OLD', 'N');

    // Lecturer was in JPA when the session closed, has since moved to JEK.
    $mover = scopingLecturer($this->faculty->faculty_id, $this->jek->department_id);

    $row = Teaching_Assigment::create(['lecturer_id' => $mover->lecturer_id, 'academic_sessions_id' => $closed->academic_sessions_id]);
    DB::table('teaching_assignments')->where('id', $row->id)->update(['department_id' => $this->jpa->department_id]);

    expect(Teaching_Assigment::inDepartment($this->jpa->department_id)->pluck('id'))->toContain($row->id)
        ->and(Teaching_Assigment::inDepartment($this->jek->department_id)->pluck('id'))->not->toContain($row->id);
});

it('does not show untagged rows in any department', function () {
    $active = scopingSession('ACT', 'Y');
    $closed = scopingSession('OLD', 'N');

    $untagged = scopingLecturer($this->faculty->faculty_id, null);

    Teaching_Assigment::create(['lecturer_id' => $untagged->lecturer_id, 'academic_sessions_id' => $active->academic_sessions_id]);
    Teaching_Assigment::create(['lecturer_id' => $untagged->lecturer_id, 'academic_sessions_id' => $closed->academic_sessions_id]);

    expect(Teaching_Assigment::inDepartment($this->jpa->department_id)->count())->toBe(0)
        ->and(Teaching_Assigment::inDepartment($this->jek->department_id)->count())->toBe(0);
});
