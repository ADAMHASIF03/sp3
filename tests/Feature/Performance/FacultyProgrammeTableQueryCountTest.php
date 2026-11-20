<?php

use App\Livewire\Admin\Faculty\FacultyTable;
use App\Livewire\Admin\Programme\ProgrammeTable;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\ProgrammeType;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Counts (departments, programmes, lecturers, courses), faculty name and
 | programme type all come from withCount() / joins in each table's
 | datasource(). If a column ever reads a relation per row instead, a page of
 | 10 costs 10+ extra queries and these fail.
 */

it('renders a page of faculties without N+1 queries', function () {
    foreach (range(1, 10) as $i) {
        Faculty::create(['faculty_code' => "FQ{$i}", 'faculty_name' => "Fakulti Query {$i}"]);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () {
        Livewire::test(FacultyTable::class)->assertSee('Fakulti Query 10');
    });
});

it('renders a page of programmes without N+1 queries', function () {
    $faculty = Faculty::create(['faculty_code' => 'FQC', 'faculty_name' => 'Fakulti Query Count']);
    $type    = ProgrammeType::create(['name' => 'DIPLOMA', 'code' => 'DD-FT', 'upstream_code' => 1]);

    foreach (range(1, 10) as $i) {
        Programme::create([
            'programme_code' => "PQ{$i}", 'programme_name' => "Programme Query {$i}", 'level' => 'Diploma',
            'faculty_id' => $faculty->faculty_id, 'programme_type_id' => $type->id,
        ]);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () {
        Livewire::test(ProgrammeTable::class)->assertSee('Programme Query 10');
    });
});
