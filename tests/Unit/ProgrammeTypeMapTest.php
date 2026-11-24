<?php

use App\Support\Clic\ProgrammeTypeMap;

/*
| CLiC level + study mode → SP3 programme type (spec, "Scope & filters").
| Same map as config/evaluation.php, built here so the test does not boot Laravel.
*/

function typeMap(): ProgrammeTypeMap
{
    return new ProgrammeTypeMap(
        [
            'ASASI'   => ['FT' => 'ASASI-FT', 'PT' => 'ASASI-FT'],
            'DIPLOMA' => ['FT' => 'DD-FT',    'PT' => 'DD-PT'],
            'IJAZAH'  => ['FT' => 'DD-FT',    'PT' => 'DD-PT'],
        ],
        ['IJAZAH', 'DIPLOMA', 'ASASI'],
    );
}

it('maps diploma and degree full time to DD-FT', function () {
    expect(typeMap()->typeCodeFor('DIPLOMA', 'FT'))->toBe('DD-FT')
        ->and(typeMap()->typeCodeFor('IJAZAH', 'FT'))->toBe('DD-FT');
});

it('maps diploma and degree part time to DD-PT', function () {
    expect(typeMap()->typeCodeFor('DIPLOMA', 'PT'))->toBe('DD-PT')
        ->and(typeMap()->typeCodeFor('IJAZAH', 'PT'))->toBe('DD-PT');
});

it('maps asasi of either mode to ASASI-FT', function () {
    expect(typeMap()->typeCodeFor('ASASI', 'FT'))->toBe('ASASI-FT')
        ->and(typeMap()->typeCodeFor('ASASI', 'PT'))->toBe('ASASI-FT');
});

it('excludes diploma pascasiswazah even though it starts with DIPLOMA', function () {
    expect(typeMap()->levelInScope('DIPLOMA PASCASISWAZAH'))->toBeFalse()
        ->and(typeMap()->typeCodeFor('DIPLOMA PASCASISWAZAH', 'FT'))->toBeNull();
});

it('excludes study modes that are not in the map, such as ODL', function () {
    expect(typeMap()->typeCodeFor('DIPLOMA', 'ODL (PART TIME)'))->toBeNull()
        ->and(typeMap()->typeCodeFor('DIPLOMA', 'FT ODL'))->toBeNull()
        ->and(typeMap()->typeCodeFor('DIPLOMA', null))->toBeNull();
});

it('ignores letter case and surrounding spaces from CLiC', function () {
    expect(typeMap()->typeCodeFor(' diploma ', 'ft'))->toBe('DD-FT')
        ->and(typeMap()->levelInScope('Asasi'))->toBeTrue();
});
