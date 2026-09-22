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
