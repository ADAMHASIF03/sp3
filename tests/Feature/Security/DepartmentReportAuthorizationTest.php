<?php

use App\Livewire\Lecturer\DepartmentReportTable;
use App\Livewire\Lecturer\DepartmentViewReport;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function authzUser(string $role, ?int $facultyId = null, ?int $departmentId = null): User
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

function appointHead(Department $department, User $user): void
{
    DB::table('departments')
        ->where('department_id', $department->department_id)
        ->update(['head_lecturer_id' => $user->lecturer->lecturer_id]);
}

beforeEach(function () {
    $this->faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->jpa = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
    $this->jek = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JEK', 'name' => 'Jabatan Ekonomi']);

    $this->session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'ACT',
        'status' => 'Y', 'evaluation_open' => 'N',
    ]);
    // Results released (hidden sessions: ResultsReleaseTest). Not fillable, hence forceFill.
    $this->session->forceFill(['results_released_at' => now()])->save();

    $this->head = authzUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);
    appointHead($this->jpa, $this->head);

    $this->peer     = authzUser('Lecturer', $this->faculty->faculty_id, $this->jpa->department_id);
    $this->outsider = authzUser('Lecturer', $this->faculty->faculty_id, $this->jek->department_id);

    $this->course = Course::create(['course_code' => 'ACC101', 'course_name' => 'Perakaunan Asas', 'credit_hours' => 3]);

    foreach ([$this->peer, $this->outsider] as $u) {
        Teaching_Assigment::create([
            'lecturer_id'          => $u->lecturer->lecturer_id,
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ]);
    }
});

it('lets the appointed HOD open the department report list', function () {
    $this->actingAs($this->head)
        ->get(route('lecturer.department-reports'))
        ->assertOk();
});

it('forbids a lecturer who is not an appointed HOD', function () {
    $this->actingAs($this->peer)
        ->get(route('lecturer.department-reports'))
        ->assertForbidden();
});

it('does not grant access through the faculty flag alone', function () {
    DB::table('lecturers')->where('lecturer_id', $this->peer->lecturer->lecturer_id)
        ->update(['can_view_faculty_reports' => true]);

    $this->actingAs($this->peer->fresh())
        ->get(route('lecturer.department-reports'))
        ->assertForbidden();
});

it('lists only lecturers in the HOD\'s department', function () {
    // The list now lives in DepartmentReportTable (PowerGrid); the page only
    // holds the session selector, summary cards and export.
    Livewire::actingAs($this->head)
        ->test(DepartmentReportTable::class)
        ->assertSee($this->peer->name)
        ->assertDontSee($this->outsider->name);
});

it('lets the HOD open a report from their own department', function () {
    $this->actingAs($this->head)
        ->get(route('lecturer.department-report.view', [
            'lecturer_id'          => $this->peer->lecturer->lecturer_id,
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ]))
        ->assertOk();
});

it('forbids the HOD from opening another department\'s report by URL', function () {
    Livewire::actingAs($this->head)
        ->test(DepartmentViewReport::class, [
            'lecturer_id'          => $this->outsider->lecturer->lecturer_id,
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ])
        ->assertForbidden();
});

it('forbids the HOD from a report that does not exist', function () {
    Livewire::actingAs($this->head)
        ->test(DepartmentViewReport::class, [
            'lecturer_id'          => $this->peer->lecturer->lecturer_id,
            'course_id'            => 999999,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ])
        ->assertForbidden();
});

it('blocks a student entirely', function () {
    $this->actingAs(authzUser('Student'))
        ->get(route('lecturer.department-reports'))
        ->assertRedirect(route('home'));
});

it('redirects a guest to login', function () {
    $this->get(route('lecturer.department-reports'))
        ->assertRedirect();
});
