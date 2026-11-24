<?php

use App\Support\StaffNumber;

it('removes leading zeros from numeric staff numbers', function (?string $in, string $out) {
    expect(StaffNumber::normalize($in))->toBe($out);
})->with([
    ['0132', '132'],
    ['00132', '132'],
    ['132', '132'],
    [' 0700 ', '700'],
    ['0000', '0'],
    ['', ''],
    [null, ''],
    ['s0132', 'S0132'],   // not all digits: only trimmed/uppercased
]);

it('pads numeric staff numbers to 4 digits for display only', function (?string $in, string $out) {
    expect(StaffNumber::display($in))->toBe($out);
})->with([
    ['135', '0135'],
    ['0135', '0135'],     // already padded input is normalised first, then padded once
    ['10', '0010'],
    ['1604', '1604'],
    ['12345', '12345'],   // longer than 4: unchanged
    ['s0132', 'S0132'],   // not all digits: unchanged
    ['', ''],
    [null, ''],
]);

it('round-trips: display() never changes what normalize() stores', function () {
    expect(StaffNumber::normalize(StaffNumber::display('135')))->toBe('135');
});
