<?php

use App\Support\Clic\SectionReport;
use App\Support\MatricNumber;

/*
| Pure logic behind the CLiC preview report. No database, no Laravel.
*/

it('reports only the fields whose value really changed', function () {
    $diff = SectionReport::diff(
        ['name' => 'ALI BIN ABU', 'email' => null, 'programme_code' => 'BE02'],
        ['name' => 'ALI BIN ABU ', 'email' => '', 'programme_code' => 'DE01'],
    );

    // trailing space and null vs '' are not changes
    expect($diff)->toBe(['programme_code' => ['from' => 'BE02', 'to' => 'DE01']]);
});

it('counts every skipped row by reason even past the list cap', function () {
    $report = new SectionReport('Student');

    foreach (range(1, SectionReport::LIST_CAP + 5) as $i) {
        $report->skipped("S{$i}", 'No group in session 262');
    }
    $report->skipped('X', 'Programme not included');

    $out = $report->toArray();

    expect($out['skipped'])->toBe(SectionReport::LIST_CAP + 6)
        ->and($out['skip_kinds'])->toBe([
            'No group in session 262' => SectionReport::LIST_CAP + 5,
            'Programme not included'  => 1,
        ])
        ->and($out['skipped_rows'])->toHaveCount(SectionReport::LIST_CAP);
});

it('keeps flagged rows out of the new / updated / skipped counts', function () {
    $report = new SectionReport('Student');
    $report->added('2552001', ['email' => null]);
    $report->flagged('2552001', 'No email in CLiC');

    $out = $report->toArray();

    expect($out['new'])->toBe(1)
        ->and($out['skipped'])->toBe(0)
        ->and($out['flag_kinds'])->toBe(['No email in CLiC' => 1]);
});

it('still lists removals when there are more new rows than the list cap', function () {
    $report = new SectionReport('Enrolment');

    foreach (range(1, SectionReport::LIST_CAP + 50) as $i) {
        $report->added("S{$i} / C1", []);
    }
    $report->removed('2552001 / ZZZ9999', ['type' => 'DD-FT']);

    $out     = $report->toArray();
    $removes = array_values(array_filter($out['changes'], fn ($c) => $c['action'] === 'remove'));

    expect($out['new'])->toBe(SectionReport::LIST_CAP + 50)
        ->and($out['removed'])->toBe(1)
        ->and($removes)->toHaveCount(1)
        ->and($removes[0]['key'])->toBe('2552001 / ZZZ9999');
});

it('normalises matric numbers the same way as the CSV import', function () {
    expect(MatricNumber::normalize(' ab12–34  5 '))->toBe('AB12-34 5')
        ->and(MatricNumber::normalize(null))->toBe('');
});
