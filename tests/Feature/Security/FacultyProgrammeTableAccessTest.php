<?php

use App\Livewire\Admin\Faculty\FacultyList;
use App\Livewire\Admin\Faculty\FacultyTable;
use App\Livewire\Admin\Programme\ProgrammeTable;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\ProgrammeType;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | FacultyTable and ProgrammeTable (PowerGrid) are their own Livewire
 | endpoints, so they are tested directly: who may load them, and whether
 | client-writable filter values reach the query unchecked. Same rules as
 | DepartmentTableAccessTest.
 */

beforeEach(function () {
    $this->admin = qaUser('Admin');

    $this->fepp = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->fsk  = Faculty::create(['faculty_code' => 'FSK',  'faculty_name' => 'Fakulti Sains Komputer']);

    Department::create(['faculty_id' => $this->fepp->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);

    $this->diploma = ProgrammeType::create(['name' => 'DIPLOMA', 'code' => 'DD-FT', 'upstream_code' => 1]);
    $this->degree  = ProgrammeType::create(['name' => 'IJAZAH',  'code' => 'BD-FT', 'upstream_code' => 2]);

    $this->accounting = Programme::create([
        'programme_code' => 'DAC1', 'programme_name' => 'Diploma Perakaunan', 'level' => 'Diploma',
        'faculty_id' => $this->fepp->faculty_id, 'programme_type_id' => $this->diploma->id,
    ]);

    $this->computing = Programme::create([
        'programme_code' => 'BCS1', 'programme_name' => 'Ijazah Sains Komputer', 'level' => 'Degree',
        'faculty_id' => $this->fsk->faculty_id, 'programme_type_id' => $this->degree->id,
    ]);
});

/* ------------------------------------------------------------ faculty */

it('forbids non-admins from loading the faculty table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(FacultyTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

it('lists faculties with their counts for an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(FacultyTable::class)
        ->assertSee('Fakulti Ekonomi')
        ->assertSee('FEPP')
        ->assertSee('Fakulti Sains Komputer');
});

it('searches faculties by name or code', function () {
    Livewire::actingAs($this->admin)
        ->test(FacultyTable::class)
        ->set('search', 'FSK')
        ->assertSee('Fakulti Sains Komputer')
        ->assertDontSee('Fakulti Ekonomi');
});

it('no longer exposes the unused faculty delete endpoints', function (string $method) {
    // The old list page had delete / confirmDelete public methods with no
    // button using them. Every public method is an HTTP endpoint, so they go.
    expect(method_exists(FacultyList::class, $method))->toBeFalse();
})->with(['delete', 'confirmDelete', 'cancelDelete', 'canDelete', 'getFacultyCount']);

/* ------------------------------------------------------------ programme */

it('forbids non-admins from loading the programme table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(ProgrammeTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

it('lists programmes with faculty and programme type for an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(ProgrammeTable::class)
        ->assertSee('Diploma Perakaunan')
        ->assertSee('Ijazah Sains Komputer')
        ->assertSee('Fakulti Ekonomi')
        ->assertSee('DIPLOMA');
});

it('filters programmes by faculty', function () {
    Livewire::actingAs($this->admin)
        ->test(ProgrammeTable::class)
        ->set('filters', ['faculty_name' => ['type' => 'select', 'value' => $this->fsk->faculty_id]])
        ->assertSee('Ijazah Sains Komputer')
        ->assertDontSee('Diploma Perakaunan');
});

it('filters programmes by programme type', function () {
    Livewire::actingAs($this->admin)
        ->test(ProgrammeTable::class)
        ->set('filters', ['programme_type_badge' => ['type' => 'select', 'value' => $this->diploma->id]])
        ->assertSee('Diploma Perakaunan')
        ->assertDontSee('Ijazah Sains Komputer');
});

it('filters programmes by level', function () {
    Livewire::actingAs($this->admin)
        ->test(ProgrammeTable::class)
        ->set('filters', ['level' => ['type' => 'select', 'value' => 'Degree']])
        ->assertSee('Ijazah Sains Komputer')
        ->assertDontSee('Diploma Perakaunan');
});

it('ignores programme filter values it does not offer', function (string $filter, mixed $value) {
    // Filter values are client-writable: anything not offered is dropped, not trusted.
    Livewire::actingAs($this->admin)
        ->test(ProgrammeTable::class)
        ->set('filters', [$filter => ['type' => 'select', 'value' => $value]])
        ->assertOk()
        ->assertSee('Diploma Perakaunan')
        ->assertSee('Ijazah Sains Komputer');
})->with([
    'faculty, not an integer' => ['faculty_name', '1 OR 1=1'],
    'type, not an integer'    => ['programme_type_badge', "1' --"],
    'level, not offered'      => ['level', 'Master'],
]);
