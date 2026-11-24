<?php

use App\Livewire\Admin\Lecturer\LecturerList;
use App\Livewire\Admin\Lecturer\LecturerTable;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Lecturers page (LecturerList), 20 Nov 2026.
 |
 | The list itself is LecturerTable (PowerGrid). This page owns the actions:
 | the table's Actions menu dispatches an event, the page confirms in a Flux
 | modal where needed, then acts. The existing behaviour of saveDepartment()
 | and toggleDepartmentReports() keeps its tests in
 | AdminDepartmentManagementTest / DepartmentReportToggleTest.
 |
 | Every public method is an HTTP endpoint and every public property is
 | client-writable (CLAUDE.md):
 |  - the lecturer a modal is about is #[Locked], set only by the server;
 |  - the old per-row helpers (counts, delete) are gone, not just unused.
 */

function lpLecturer(array $lecturer = [], ?string $email = null, ?string $password = 'Password123'): Lecturer
{
    $user = qaUser('Lecturer', $email, $password);

    return Lecturer::create($lecturer + ['staff_number' => uniqid('S'), 'users_id' => $user->id])->load('user');
}

beforeEach(function () {
    $this->admin   = qaUser('Admin');
    $this->faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->jpa     = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
});

/* ------------------------------------------------------------ page */

it('shows the lecturer table to an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->assertOk()
        ->assertSeeLivewire(LecturerTable::class);
});

it('does not render the lecturer table for a non-admin', function () {
    // The route is admin-only; this is the page's own guard, so a non-admin
    // reaching the component never mounts the table.
    $lecturer = lpLecturer(['faculty_id' => $this->faculty->faculty_id]);

    Livewire::actingAs($lecturer->user)
        ->test(LecturerList::class)
        ->assertDontSeeLivewire(LecturerTable::class);
});

/* ------------------------------------------------------------ locked state */

it('does not let the browser switch which lecturer the department form edits', function () {
    $a = lpLecturer(['faculty_id' => $this->faculty->faculty_id]);
    $b = lpLecturer(['faculty_id' => $this->faculty->faculty_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('openSetDepartment', $a->lecturer_id)
        ->set('editingLecturerId', $b->lecturer_id);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not let the browser switch which lecturer a confirmation is about', function () {
    $a = lpLecturer();
    $b = lpLecturer();

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('confirmResetPassword', $a->lecturer_id)
        ->set('selectedId', $b->lecturer_id);
})->throws(CannotUpdateLockedPropertyException::class);

/* ------------------------------------------------------------ removed endpoints */

it('no longer exposes the old per-row helpers and delete endpoints', function (string $method) {
    $l = lpLecturer();

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call($method, $l->lecturer_id);
})->with([
    'getEvaluationDetails',
    'getStudentEvaluationCount',
    'getTeachingAssignmentCount',
    'getEvaluationCount',
    'getTeachingSubjects',
    'canDelete',
    'confirmDelete',
])->throws(MethodNotFoundException::class);

/* ------------------------------------------------------------ reset password */

it('resets a password only after the admin confirms', function () {
    $l = lpLecturer();

    $page = Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('confirmResetPassword', $l->lecturer_id)
        ->assertSet('selectedId', $l->lecturer_id);

    expect($l->user->fresh()->password)->not->toBeNull();

    $page->call('resetSelectedPassword');

    expect($l->user->fresh()->password)->toBeNull();
});

it('forbids a non-admin from starting a password reset', function () {
    $l = lpLecturer();

    Livewire::actingAs(qaUser('Lecturer'))
        ->test(LecturerList::class)
        ->call('confirmResetPassword', $l->lecturer_id)
        ->assertForbidden();
});

it('refuses to reset a password when no lecturer was chosen', function () {
    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('resetSelectedPassword')
        ->assertNotFound();
});

/* ------------------------------------------------------------ department report access */

it('asks before replacing the current HOD', function () {
    $old = lpLecturer(['faculty_id' => $this->faculty->faculty_id, 'department_id' => $this->jpa->department_id]);
    $new = lpLecturer(['faculty_id' => $this->faculty->faculty_id, 'department_id' => $this->jpa->department_id]);
    $this->jpa->forceFill(['head_lecturer_id' => $old->lecturer_id])->save();

    $page = Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('requestDepartmentReports', $new->lecturer_id)
        ->assertSet('selectedId', $new->lecturer_id);

    expect($this->jpa->fresh()->head_lecturer_id)->toBe($old->lecturer_id);   // not yet

    $page->call('confirmDepartmentReports');

    expect($this->jpa->fresh()->head_lecturer_id)->toBe($new->lecturer_id);
});

it('gives department report access straight away when the department has no HOD', function () {
    $l = lpLecturer(['faculty_id' => $this->faculty->faculty_id, 'department_id' => $this->jpa->department_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('requestDepartmentReports', $l->lecturer_id)
        ->assertSet('selectedId', null);

    expect($this->jpa->fresh()->head_lecturer_id)->toBe($l->lecturer_id);
});

it('removes department report access straight away', function () {
    $l = lpLecturer(['faculty_id' => $this->faculty->faculty_id, 'department_id' => $this->jpa->department_id]);
    $this->jpa->forceFill(['head_lecturer_id' => $l->lecturer_id])->save();

    Livewire::actingAs($this->admin)
        ->test(LecturerList::class)
        ->call('requestDepartmentReports', $l->lecturer_id);

    expect($this->jpa->fresh()->head_lecturer_id)->toBeNull();
});

it('forbids a non-admin from changing department report access', function () {
    $l = lpLecturer(['faculty_id' => $this->faculty->faculty_id, 'department_id' => $this->jpa->department_id]);

    Livewire::actingAs(qaUser('Lecturer'))
        ->test(LecturerList::class)
        ->call('requestDepartmentReports', $l->lecturer_id)
        ->assertForbidden();

    expect($this->jpa->fresh()->head_lecturer_id)->toBeNull();
});
