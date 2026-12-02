<?php

use App\Support\Clic\ApplyGuard;

/*
| The brakes on "Apply students & enrolment". Pure logic only — measure()
| reads SP3 and is covered through the page tests.
*/

function guard(): ApplyGuard
{
    // removals 5% / min 50, sign-outs 2% / min 20, students 90% from 50,
    // lecturer sign-outs 5% / min 25
    return new ApplyGuard(5, 50, 2, 20, 90, 50, 5, 25);
}

/** Measures for a normal day: nothing near a limit. */
function measures(array $overrides = []): array
{
    return $overrides + [
        'removals'             => 3,
        'sign_outs'            => 8,
        'sp3_enrolments'       => 16_574,
        'sp3_session_students' => 2_540,
        'sp3_active_students'  => 9_000,
        'clic_students'        => 2_653,
    ];
}

function removal(int $student, int $course = 7, int $session = 3): array
{
    return ['student_id' => $student, 'course_id' => $course, 'academic_sessions_id' => $session, 'reason' => 'dropped in CLiC'];
}

/* ---------------------------------------------------- only what was shown */

it('carries out only the removals and sign-outs the preview showed', function () {
    $approved = ApplyGuard::approved([
        'enrol_remove' => [removal(1), removal(2)],
        'deactivate'   => [['matric' => '2552001', 'reason' => 'CLiC: QUIT']],
    ]);

    // CLiC moved on: student 2 re-registered the course, student 3 dropped
    // one, and another student quit.
    $fresh = [
        'enrol_add'    => [['matric' => '2552009', 'course_code' => 'PBIM3073']],
        'enrol_remove' => [removal(1), removal(3)],
        'deactivate'   => [['matric' => '2552001', 'reason' => 'CLiC: QUIT'], ['matric' => '2552002', 'reason' => 'CLiC: QUIT']],
    ];

    [$plan, $held] = ApplyGuard::restrict($fresh, $approved);

    expect($plan['enrol_remove'])->toBe([removal(1)])
        ->and(array_column($plan['deactivate'], 'matric'))->toBe(['2552001'])
        ->and($plan['enrol_add'])->toBe($fresh['enrol_add'])
        ->and($held)->toBe(['enrol_remove' => 1, 'deactivate' => 1, 'lecturer_deactivate' => 0]);
});

it('signs out only the lecturers the preview showed', function () {
    $approved = ApplyGuard::approved(['lecturer_deactivate' => [['staff' => '1200', 'reason' => 'CLiC: inactive']]]);

    $fresh = ['lecturer_deactivate' => [
        ['staff' => '1200', 'reason' => 'CLiC: inactive'],
        ['staff' => '1300', 'reason' => 'CLiC: inactive'],   // new since the preview
    ]];

    [$plan, $held] = ApplyGuard::restrict($fresh, $approved);

    expect(array_column($plan['lecturer_deactivate'], 'staff'))->toBe(['1200'])
        ->and($held['lecturer_deactivate'])->toBe(1);
});

it('signs out no lecturer for a preview made before lecturer sign-outs existed', function () {
    // An older run's approved list has no lecturer key at all.
    [$plan, $held] = ApplyGuard::restrict(
        ['lecturer_deactivate' => [['staff' => '1200', 'reason' => 'CLiC: inactive']]],
        ['enrol_remove' => [], 'deactivate' => []],
    );

    expect($plan['lecturer_deactivate'])->toBe([])
        ->and($held['lecturer_deactivate'])->toBe(1);
});

it('matches a removal on student, course and session together', function () {
    $approved = ApplyGuard::approved(['enrol_remove' => [removal(1, course: 7)]]);

    [$plan] = ApplyGuard::restrict(['enrol_remove' => [removal(1, course: 8)]], $approved);

    expect($plan['enrol_remove'])->toBe([]);
});

it('removes nothing when the preview listed no removals', function () {
    [$plan, $held] = ApplyGuard::restrict(['enrol_remove' => [removal(1)], 'deactivate' => []], ApplyGuard::approved([]));

    expect($plan['enrol_remove'])->toBe([])
        ->and($held['enrol_remove'])->toBe(1);
});

/* ---------------------------------------------------------------- limits */

it('raises nothing on a normal day', function () {
    expect(guard()->breaches(measures()))->toBe([]);
});

it('stops on too many enrolment removals', function () {
    // 5% of 16,574 = 829
    expect(guard()->breaches(measures(['removals' => 829])))->toBe([])
        ->and(guard()->breaches(measures(['removals' => 830])))->toHaveKey(ApplyGuard::REMOVALS);
});

it('does not trip on a few removals in a small session', function () {
    // 5% of 200 is 10, but the floor is 50.
    expect(guard()->breaches(measures(['removals' => 50, 'sp3_enrolments' => 200, 'sp3_session_students' => 40])))->toBe([]);
});

it('stops on too many sign-outs', function () {
    // 2% of 9,000 = 180
    expect(guard()->breaches(measures(['sign_outs' => 181])))->toHaveKey(ApplyGuard::SIGN_OUTS);
});

it('stops when CLiC has far fewer students than SP3 already has', function () {
    // 90% of 2,540 = 2,286
    expect(guard()->breaches(measures(['clic_students' => 2_286])))->toBe([])
        ->and(guard()->breaches(measures(['clic_students' => 1_200])))->toHaveKey(ApplyGuard::STUDENTS);
});

it('stops on too many lecturer sign-outs, with a floor of 25', function () {
    // 5% of 363 = 19, so the floor of 25 applies.
    $m = ['sp3_active_lecturers' => 363];

    expect(guard()->breaches(measures($m + ['lecturer_sign_outs' => 25])))->toBe([])
        ->and(guard()->breaches(measures($m + ['lecturer_sign_outs' => 26])))->toHaveKey(ApplyGuard::LECTURER_SIGN_OUTS);
});

it('uses 5% of lecturers once that is above the floor', function () {
    // 5% of 1,000 = 50
    $m = ['sp3_active_lecturers' => 1_000];

    expect(guard()->breaches(measures($m + ['lecturer_sign_outs' => 50])))->toBe([])
        ->and(guard()->breaches(measures($m + ['lecturer_sign_outs' => 51])))->toHaveKey(ApplyGuard::LECTURER_SIGN_OUTS);
});

it('skips the student-count check on the first fetch of a new session', function () {
    expect(guard()->breaches(measures(['sp3_session_students' => 0, 'clic_students' => 0, 'sp3_enrolments' => 0])))->toBe([]);
});
