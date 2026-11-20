<?php

use App\Livewire\Admin\Courses\CourseTable;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Programme;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | CourseTable (PowerGrid) is its own Livewire endpoint, so it is tested
 | directly: who may load it, and whether client-writable filter values reach
 | the query unchecked. Same rules as the department / programme tables.
 |
 | A course belongs to many programmes (course_programme pivot), so the
 | faculty and programme filters match through that pivot.
 */

beforeEach(function () {
    $this->admin = qaUser('Admin');

    $this->fepp = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->fsk  = Faculty::create(['faculty_code' => 'FSK',  'faculty_name' => 'Fakulti Sains Komputer']);

    $this->accounting = Programme::create(['programme_code' => 'DAC1', 'programme_name' => 'Diploma Perakaunan', 'faculty_id' => $this->fepp->faculty_id]);
    $this->computing  = Programme::create(['programme_code' => 'BCS1', 'programme_name' => 'Ijazah Sains Komputer', 'faculty_id' => $this->fsk->faculty_id]);

    $this->ledger = Course::create(['course_code' => 'ACC101', 'course_name' => 'Perakaunan Asas', 'credit_hours' => 3]);
    $this->coding = Course::create(['course_code' => 'CSC101', 'course_name' => 'Pengaturcaraan Asas', 'credit_hours' => 4]);

    DB::table('course_programme')->insert([
        ['course_id' => $this->ledger->course_id, 'programme_id' => $this->accounting->programme_id],
        ['course_id' => $this->coding->course_id, 'programme_id' => $this->computing->programme_id],
    ]);
});

it('forbids non-admins from loading the course table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(CourseTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

it('lists courses with their programme and faculty for an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(CourseTable::class)
        ->assertSee('Perakaunan Asas')
        ->assertSee('ACC101')
        ->assertSee('DAC1')
        ->assertSee('Pengaturcaraan Asas');
});

it('searches courses by name or code', function () {
    Livewire::actingAs($this->admin)
        ->test(CourseTable::class)
        ->set('search', 'CSC101')
        ->assertSee('Pengaturcaraan Asas')
        ->assertDontSee('Perakaunan Asas');
});

it('filters courses by faculty through their programmes', function () {
    Livewire::actingAs($this->admin)
        ->test(CourseTable::class)
        ->set('filters', ['faculty_summary' => ['type' => 'select', 'value' => $this->fsk->faculty_id]])
        ->assertSee('Pengaturcaraan Asas')
        ->assertDontSee('Perakaunan Asas');
});

it('filters courses by programme', function () {
    Livewire::actingAs($this->admin)
        ->test(CourseTable::class)
        ->set('filters', ['programme_summary' => ['type' => 'select', 'value' => $this->accounting->programme_id]])
        ->assertSee('Perakaunan Asas')
        ->assertDontSee('Pengaturcaraan Asas');
});

it('ignores filter values that are not integers', function (string $filter) {
    // Filter values are client-writable: anything that is not a whole number is dropped, not trusted.
    Livewire::actingAs($this->admin)
        ->test(CourseTable::class)
        ->set('filters', [$filter => ['type' => 'select', 'value' => '1 OR 1=1']])
        ->assertOk()
        ->assertSee('Perakaunan Asas')
        ->assertSee('Pengaturcaraan Asas');
})->with(['faculty_summary', 'programme_summary']);

it('sorts courses by code', function () {
    Livewire::actingAs($this->admin)
        ->test(CourseTable::class)
        ->call('sortBy', 'courses.course_code')
        ->assertSeeInOrder(['ACC101', 'CSC101']);
});
