<?php

use App\Livewire\Admin\Department\DepartmentList;
use App\Livewire\Admin\Department\DepartmentTable;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\User;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | DepartmentTable (PowerGrid) is its own Livewire endpoint, so it is tested
 | directly, not only through the page route: who may load it, and whether
 | client-writable filter values reach the query unchecked.
 */

function dtHead(Department $department): Lecturer
{
    $user = qaUser('Lecturer');
    $user->forceFill(['name' => 'Dr Head ' . $department->code])->save();

    $lecturer = Lecturer::create([
        'staff_number'  => uniqid('S'),
        'users_id'      => $user->id,
        'faculty_id'    => $department->faculty_id,
        'department_id' => $department->department_id,
    ]);

    // head_lecturer_id is not fillable — set explicitly, as the admin action does.
    $department->head_lecturer_id = $lecturer->lecturer_id;
    $department->save();

    return $lecturer;
}

beforeEach(function () {
    $this->admin = qaUser('Admin');

    $this->fepp = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->fsk  = Faculty::create(['faculty_code' => 'FSK',  'faculty_name' => 'Fakulti Sains Komputer']);

    $this->jpa = Department::create(['faculty_id' => $this->fepp->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
    $this->jsk = Department::create(['faculty_id' => $this->fsk->faculty_id,  'code' => 'JSK', 'name' => 'Jabatan Sains Komputer']);

    dtHead($this->jpa);
});

it('forbids non-admins from loading the department table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(DepartmentTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

it('lists departments with faculty and HOD for an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->assertSee('Jabatan Perakaunan')
        ->assertSee('Jabatan Sains Komputer')
        ->assertSee('Fakulti Ekonomi')
        ->assertSee('Dr Head JPA')
        ->assertSee('Not appointed');
});

it('filters by faculty', function () {
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->set('filters', ['faculty_name' => ['type' => 'select', 'value' => $this->fsk->faculty_id]])
        ->assertSee('Jabatan Sains Komputer')
        ->assertDontSee('Jabatan Perakaunan');
});

it('ignores a faculty filter value that is not an integer', function () {
    // The filter value is client-writable. A non-integer must not reach the
    // query (and must not error): the builder closure drops it.
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->set('filters', ['faculty_name' => ['type' => 'select', 'value' => '1 OR 1=1']])
        ->assertSee('Jabatan Sains Komputer')
        ->assertSee('Jabatan Perakaunan');
});

it('filters by HOD status', function () {
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->set('filters', ['head_name' => ['type' => 'select', 'value' => 'none']])
        ->assertSee('Jabatan Sains Komputer')
        ->assertDontSee('Jabatan Perakaunan');
});

it('ignores an unknown HOD status value', function () {
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->set('filters', ['head_name' => ['type' => 'select', 'value' => 'anything']])
        ->assertSee('Jabatan Sains Komputer')
        ->assertSee('Jabatan Perakaunan');
});

it('opens the appoint modal from the table event', function () {
    // The table button dispatches `department-appoint`; DepartmentList handles it.
    Livewire::actingAs($this->admin)
        ->test(DepartmentList::class)
        ->dispatch('department-appoint', departmentId: $this->jsk->department_id)
        ->assertSet('appointingDepartmentId', $this->jsk->department_id);
});

it('still forbids a non-admin from opening the appoint modal via the event', function () {
    $lecturer = User::find(Department::find($this->jpa->department_id)->head->users_id);

    Livewire::actingAs($lecturer)
        ->test(DepartmentList::class)
        ->dispatch('department-appoint', departmentId: $this->jsk->department_id)
        ->assertForbidden();
});

/* ---------------- Stat-card quick filters ---------------- */

it('applies the no-HOD quick filter from a stat card', function () {
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->dispatch('department-quick-filter', filter: 'no-hod')
        ->assertSee('Jabatan Sains Komputer')
        ->assertDontSee('Jabatan Perakaunan');
});

it('applies the no-lecturers quick filter from a stat card', function () {
    // JPA has its HOD as a lecturer (dtHead tags them in); JSK has none.
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->dispatch('department-quick-filter', filter: 'no-lecturers')
        ->assertSee('Jabatan Sains Komputer')
        ->assertDontSee('Jabatan Perakaunan');
});

it('ignores a quick filter key that is not whitelisted', function () {
    // The key comes from the browser; only the two card keys are accepted.
    Livewire::actingAs($this->admin)
        ->test(DepartmentTable::class)
        ->dispatch('department-quick-filter', filter: 'head_name')
        ->assertSee('Jabatan Sains Komputer')
        ->assertSee('Jabatan Perakaunan');
});

it('shows both stat card counts on the department page', function () {
    Livewire::actingAs($this->admin)
        ->test(DepartmentList::class)
        ->assertViewHas('noHeadCount', 1)
        ->assertViewHas('emptyCount', 1)
        ->assertSee('No HOD appointed')
        ->assertSee('No lecturers tagged');
});
