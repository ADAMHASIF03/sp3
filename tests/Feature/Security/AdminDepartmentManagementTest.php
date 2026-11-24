<?php

use App\Livewire\Admin\AcademicSession\AcademicSessionList;
use App\Livewire\Admin\Department\DepartmentList;
use App\Livewire\Admin\Lecturer\LecturerList;
use App\Livewire\Admin\Lecturer\LecturerTable;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\ProgrammeType;
use App\Models\Teaching_Assigment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function adminMakeUser(string $role, ?int $facultyId = null, ?int $departmentId = null): User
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
    $this->admin = adminMakeUser('Admin');

    $this->fepp = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->fsk  = Faculty::create(['faculty_code' => 'FSK',  'faculty_name' => 'Fakulti Sains Komputer']);

    $this->jpa = Department::create(['faculty_id' => $this->fepp->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
    $this->jek = Department::create(['faculty_id' => $this->fepp->faculty_id, 'code' => 'JEK', 'name' => 'Jabatan Ekonomi']);
    $this->jsk = Department::create(['faculty_id' => $this->fsk->faculty_id,  'code' => 'JSK', 'name' => 'Jabatan Sains Komputer']);
});

/* ---------------- HOD appointment ---------------- */

it('lets admin appoint an HOD and moves them into that department', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jek->department_id);

    Livewire::actingAs($this->admin)
        ->test(DepartmentList::class)
        ->call('openAppoint', $this->jpa->department_id)
        ->set('headLecturerId', $lecturer->lecturer->lecturer_id)
        ->call('saveHead')
        ->assertHasNoErrors();

    $l = $lecturer->lecturer->fresh();

    expect($this->jpa->fresh()->head_lecturer_id)->toBe($l->lecturer_id)
        ->and($l->department_id)->toBe($this->jpa->department_id)
        ->and($l->department_tagged_by)->toBe('admin');
});

it('rejects an HOD from another faculty', function () {
    $foreign = adminMakeUser('Lecturer', $this->fsk->faculty_id, $this->jsk->department_id);

    Livewire::actingAs($this->admin)
        ->test(DepartmentList::class)
        ->call('openAppoint', $this->jpa->department_id)
        ->set('headLecturerId', $foreign->lecturer->lecturer_id)
        ->call('saveHead')
        ->assertHasErrors(['headLecturerId' => 'exists']);

    expect($this->jpa->fresh()->head_lecturer_id)->toBeNull();
});

it('does not let one lecturer head two departments', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id);
    DB::table('departments')->where('department_id', $this->jpa->department_id)
        ->update(['head_lecturer_id' => $lecturer->lecturer->lecturer_id]);

    Livewire::actingAs($this->admin)
        ->test(DepartmentList::class)
        ->call('openAppoint', $this->jek->department_id)
        ->set('headLecturerId', $lecturer->lecturer->lecturer_id)
        ->call('saveHead')
        ->assertHasErrors('headLecturerId');

    expect($this->jek->fresh()->head_lecturer_id)->toBeNull();
});

it('lets admin remove an HOD', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id);
    DB::table('departments')->where('department_id', $this->jpa->department_id)
        ->update(['head_lecturer_id' => $lecturer->lecturer->lecturer_id]);

    Livewire::actingAs($this->admin)
        ->test(DepartmentList::class)
        ->call('removeHead', $this->jpa->department_id);

    expect($this->jpa->fresh()->head_lecturer_id)->toBeNull();
});

it('forbids a non-admin from appointing an HOD', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id);

    Livewire::actingAs($lecturer)
        ->test(DepartmentList::class)
        ->call('removeHead', $this->jpa->department_id)
        ->assertForbidden();
});

/* ---------------- Admin sets a lecturer's department ---------------- */

it('lets admin set a lecturer\'s department within their faculty', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('openSetDepartment', $lecturer->lecturer->lecturer_id)
        ->set('editDepartmentId', $this->jek->department_id)
        ->call('saveDepartment')
        ->assertHasNoErrors();

    $l = $lecturer->lecturer->fresh();

    expect($l->department_id)->toBe($this->jek->department_id)
        ->and($l->department_tagged_by)->toBe('admin');
});

it('rejects a department outside the lecturer\'s faculty', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('openSetDepartment', $lecturer->lecturer->lecturer_id)
        ->set('editDepartmentId', $this->jsk->department_id)
        ->call('saveDepartment')
        ->assertHasErrors(['editDepartmentId' => 'exists']);

    expect($lecturer->lecturer->fresh()->department_id)->toBeNull();
});

it('does not let admin move an appointed HOD out of their department', function () {
    $lecturer = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id);
    DB::table('departments')->where('department_id', $this->jpa->department_id)
        ->update(['head_lecturer_id' => $lecturer->lecturer->lecturer_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('openSetDepartment', $lecturer->lecturer->lecturer_id)
        ->set('editDepartmentId', $this->jek->department_id)
        ->call('saveDepartment')
        ->assertHasErrors('editDepartmentId');

    expect($lecturer->lecturer->fresh()->department_id)->toBe($this->jpa->department_id);
});

it('filters lecturers teaching this session with no department', function () {
    $type    = ProgrammeType::create(['name' => 'Ijazah Sarjana Muda']);
    $session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'ACT',
        'status' => 'Y', 'evaluation_open' => 'N', 'programme_type_id' => $type->id,
    ]);

    $untaggedTeaching = adminMakeUser('Lecturer', $this->fepp->faculty_id);
    $untaggedIdle     = adminMakeUser('Lecturer', $this->fepp->faculty_id);
    $tagged           = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id);

    foreach ([$untaggedTeaching, $tagged] as $u) {
        Teaching_Assigment::create(['lecturer_id' => $u->lecturer->lecturer_id, 'academic_sessions_id' => $session->academic_sessions_id]);
    }

    // The list is LecturerTable (PowerGrid) since 20 Nov 2026; the dashboard's
    // ?tagging=untagged_teaching link opens the matching tab.
    Livewire::actingAs($this->admin)
        ->withQueryParams(['tagging' => 'untagged_teaching'])
        ->test(LecturerTable::class)
        ->assertSee($untaggedTeaching->name)
        ->assertDontSee($untaggedIdle->name)
        ->assertDontSee($tagged->name);
});

/* ---------------- Department saved when a session is replaced ---------------- */

it('saves departments onto the old session when a new session is activated', function () {
    $type = ProgrammeType::create(['name' => 'Ijazah Sarjana Muda']);

    $old = AcademicSession::create([
        'academic_year' => '2025/2026', 'term' => 2, 'session_code' => 'OLD',
        'status' => 'Y', 'evaluation_open' => 'Y', 'programme_type_id' => $type->id,
    ]);
    $new = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'NEW',
        'status' => 'N', 'evaluation_open' => 'N', 'programme_type_id' => $type->id,
    ]);

    $tagged   = adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id);
    $untagged = adminMakeUser('Lecturer', $this->fepp->faculty_id);

    $rowTagged   = Teaching_Assigment::create(['lecturer_id' => $tagged->lecturer->lecturer_id,   'academic_sessions_id' => $old->academic_sessions_id]);
    $rowUntagged = Teaching_Assigment::create(['lecturer_id' => $untagged->lecturer->lecturer_id, 'academic_sessions_id' => $old->academic_sessions_id]);
    $rowNew      = Teaching_Assigment::create(['lecturer_id' => $tagged->lecturer->lecturer_id,   'academic_sessions_id' => $new->academic_sessions_id]);

    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->call('toggleStatus', $new->academic_sessions_id);

    expect($old->fresh()->status)->toBe('N')
        ->and($new->fresh()->status)->toBe('Y')
        ->and($rowTagged->fresh()->department_id)->toBe($this->jpa->department_id)
        ->and($rowUntagged->fresh()->department_id)->toBeNull()
        ->and($rowNew->fresh()->department_id)->toBeNull(); // new active session is not saved

    // Moving the lecturer afterwards does not move the closed session's report.
    DB::table('lecturers')->where('lecturer_id', $tagged->lecturer->lecturer_id)
        ->update(['department_id' => $this->jek->department_id]);

    expect(Teaching_Assigment::inDepartment($this->jpa->department_id)->pluck('id'))->toContain($rowTagged->id);
});

it('forbids a non-admin from activating a session', function () {
    $type = ProgrammeType::create(['name' => 'Diploma']);
    $s = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'X',
        'status' => 'N', 'evaluation_open' => 'N', 'programme_type_id' => $type->id,
    ]);

    Livewire::actingAs(adminMakeUser('Lecturer', $this->fepp->faculty_id, $this->jpa->department_id))
        ->test(AcademicSessionList::class)
        ->call('toggleStatus', $s->academic_sessions_id)
        ->assertForbidden();

    expect($s->fresh()->status)->toBe('N');
});
