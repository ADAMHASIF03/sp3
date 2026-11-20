<?php

use App\Livewire\Admin\AcademicSession\AcademicSessionList;
use App\Models\AcademicSession;
use App\Models\ProgrammeType;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | The session list is a Flux table on AcademicSessionList. Programme type is
 | eager loaded, so a page of sessions costs the same few queries however many
 | rows it shows.
 */

it('renders a page of sessions without N+1 queries', function () {
    $types = collect(['DIPLOMA', 'ASASI', 'SARJANA'])
        ->map(fn ($name) => ProgrammeType::create(['name' => $name]));

    foreach (range(1, 10) as $i) {
        AcademicSession::create([
            'academic_year' => sprintf('20%02d/20%02d', $i, $i + 1), 'term' => 1, 'session_code' => "Q{$i}",
            'status' => 'N', 'evaluation_open' => 'N', 'programme_type_id' => $types[$i % 3]->id,
        ]);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () {
        Livewire::test(AcademicSessionList::class)->assertSee('2010/2011');
    });
});
