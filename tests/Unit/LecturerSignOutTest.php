<?php

use App\Support\Clic\LecturerSignOut;

/*
| Who the CLiC fetch signs out (or back in) among SP3 lecturers — pure rules,
| no database (agreed 2 Dec 2026):
|
|   CLiC isActive N  → sign out, unless CLiC also tags them to teach in this
|                      session (CLiC contradicts itself: flag, change nothing)
|   CLiC isActive Y  → switch back on, but only if the FETCH signed them out
|                      (reason "CLiC: …"); an admin's sign-out is never undone
|   not in CLiC      → flag, change nothing ("not found" is not "left")
|   role ≠ Lecturer  → never touched
*/

/** One SP3 lecturer row as ClicPreview reads it. */
function sp3Lecturer(string $staff, array $overrides = []): array
{
    return $overrides + [
        'staff_number'       => $staff,
        'name'               => "LECTURER {$staff}",
        'users_id'           => 100 + (int) $staff,
        'role'               => 'Lecturer',
        'deactivated_at'     => null,
        'deactivated_reason' => null,
    ];
}

function clicStaff(string $staffNo, ?string $active = 'Y'): array
{
    return ['staff_no' => $staffNo, 'is_active' => $active];
}

function decide(array $clic, array $sp3, array $tagged = []): array
{
    return LecturerSignOut::decide($clic, $sp3, array_fill_keys($tagged, true), '262');
}

it('signs out a lecturer CLiC marks inactive', function () {
    $out = decide([clicStaff('1200', 'N')], [sp3Lecturer('1200')]);

    expect($out['deactivate'])->toBe([['staff' => '1200', 'name' => 'LECTURER 1200', 'reason' => LecturerSignOut::REASON]])
        ->and($out['reactivate'])->toBe([])
        ->and($out['unchanged'])->toBe(0);
});

it('matches CLiC staff numbers with leading zeros (0673 = 673)', function () {
    $out = decide([clicStaff('0673', 'N')], [sp3Lecturer('673')]);

    expect(array_column($out['deactivate'], 'staff'))->toBe(['673']);
});

it('does not sign out a lecturer CLiC still tags to teach in this session', function () {
    $out = decide([clicStaff('1200', 'N')], [sp3Lecturer('1200')], tagged: ['1200']);

    expect($out['deactivate'])->toBe([])
        ->and($out['flags'][0]['kind'])->toBe('Inactive in CLiC but tagged to teach in 262 — left as it is');
});

it('flags a lecturer CLiC does not have, and changes nothing', function () {
    $out = decide([clicStaff('9999', 'Y')], [sp3Lecturer('1200')]);

    expect($out['deactivate'])->toBe([])
        ->and($out['flags'])->toBe([['staff' => '1200', 'kind' => 'Not found in CLiC — left as it is', 'detail' => 'LECTURER 1200']]);
});

it('switches back on a lecturer the fetch signed out, once CLiC has them active again', function () {
    $out = decide([clicStaff('1200', 'Y')], [sp3Lecturer('1200', ['deactivated_at' => '2026-12-01 10:00:00', 'deactivated_reason' => LecturerSignOut::REASON])]);

    expect($out['reactivate'])->toBe([['staff' => '1200', 'name' => 'LECTURER 1200']]);
});

it('never undoes a sign-out an admin made', function (?string $reason) {
    $out = decide([clicStaff('1200', 'Y')], [sp3Lecturer('1200', ['deactivated_at' => '2026-12-01 10:00:00', 'deactivated_reason' => $reason])]);

    expect($out['reactivate'])->toBe([])
        ->and($out['unchanged'])->toBe(1);
})->with([
    'no reason'    => [null],
    'admin reason' => ['Left UIS (admin)'],
]);

it('never touches an account that is not role Lecturer', function () {
    $out = decide([clicStaff('1200', 'N')], [sp3Lecturer('1200', ['role' => 'Admin'])]);

    expect($out['deactivate'])->toBe([])
        ->and($out['flags'])->toBe([])
        ->and($out['unchanged'])->toBe(0);
});

it('leaves an already signed-out lecturer alone', function () {
    $out = decide([clicStaff('1200', 'N')], [sp3Lecturer('1200', ['deactivated_at' => '2026-12-01 10:00:00', 'deactivated_reason' => LecturerSignOut::REASON])]);

    expect($out['deactivate'])->toBe([])
        ->and($out['unchanged'])->toBe(1);
});

it('changes nothing when CLiC has the same staff number twice with different statuses', function () {
    // CLiC staff_no is unique, but "0673" and "673" are the same person to SP3.
    $out = decide([clicStaff('0673', 'Y'), clicStaff('673', 'N')], [sp3Lecturer('673')]);

    expect($out['deactivate'])->toBe([])
        ->and($out['flags'][0]['kind'])->toBe('CLiC has this staff number twice, active and inactive — left as it is');
});

it('treats a blank or unknown CLiC status as unclear, not as inactive', function () {
    $out = decide([clicStaff('1200', null)], [sp3Lecturer('1200')]);

    expect($out['deactivate'])->toBe([])
        ->and($out['flags'][0]['kind'])->toBe('No clear status in CLiC — left as it is');
});

it('skips an SP3 lecturer without an account', function () {
    $out = decide([clicStaff('1200', 'N')], [sp3Lecturer('1200', ['users_id' => null])]);

    expect($out['deactivate'])->toBe([]);
});
