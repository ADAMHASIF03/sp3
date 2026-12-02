<?php

use App\Livewire\Student\AddEvaluation;
use App\Support\Clic\ApplyGuard;
use App\Support\Clic\LecturerSignOut;
use App\Support\Clic\StudentEnrolmentWriter;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| Lecturer sign-out from the CLiC fetch (2 Dec 2026): writing it, and what it
| must NOT do. The decision itself is tested in tests/Unit/LecturerSignOutTest.
|
| Signing a lecturer out only stops sign-in and new picks: evaluations stay,
| and a student who already chose them can still evaluate them.
*/

beforeEach(function () {
    $this->world    = qaWorld();
    $this->lecturer = qaLecturer($this->world, '1200');
});

function signOutPlan(array $deactivate = [], array $reactivate = []): array
{
    return ['lecturer_deactivate' => $deactivate, 'lecturer_reactivate' => $reactivate];
}

it('signs out a lecturer listed in the plan, with the CLiC reason', function () {
    $result = (new StudentEnrolmentWriter())->apply(signOutPlan([['staff' => '1200', 'reason' => LecturerSignOut::REASON]]));

    $user = $this->lecturer->user->fresh();

    expect($result['lecturers_deactivated'])->toBe(1)
        ->and($user->deactivated_at)->not->toBeNull()
        ->and($user->deactivated_reason)->toBe(LecturerSignOut::REASON);
});

it('matches the plan staff number with leading zeros', function () {
    (new StudentEnrolmentWriter())->apply(signOutPlan([['staff' => '01200', 'reason' => LecturerSignOut::REASON]]));

    expect($this->lecturer->user->fresh()->deactivated_at)->not->toBeNull();
});

it('switches a lecturer the fetch signed out back on', function () {
    $this->lecturer->user->forceFill(['deactivated_at' => now(), 'deactivated_reason' => LecturerSignOut::REASON])->save();

    $result = (new StudentEnrolmentWriter())->apply(signOutPlan(reactivate: [['staff' => '1200']]));

    expect($result['lecturers_reactivated'])->toBe(1)
        ->and($this->lecturer->user->fresh()->deactivated_at)->toBeNull();
});

it('never switches back on a lecturer an admin signed out, even if the plan says so', function () {
    // Re-checked inside the transaction, not only in the preview.
    $this->lecturer->user->forceFill(['deactivated_at' => now(), 'deactivated_reason' => 'Left UIS (admin)'])->save();

    $result = (new StudentEnrolmentWriter())->apply(signOutPlan(reactivate: [['staff' => '1200']]));

    expect($result['lecturers_reactivated'])->toBe(0)
        ->and($this->lecturer->user->fresh()->deactivated_at)->not->toBeNull();
});

it('never signs out an account that is not role Lecturer, even if the plan says so', function () {
    $this->lecturer->user->forceFill(['role' => 'Admin'])->save();

    $result = (new StudentEnrolmentWriter())->apply(signOutPlan([['staff' => '1200', 'reason' => LecturerSignOut::REASON]]));

    expect($result['lecturers_deactivated'])->toBe(0)
        ->and($this->lecturer->user->fresh()->deactivated_at)->toBeNull();
});

it('keeps evaluations and lets a student still evaluate a chosen lecturer who left', function () {
    $student = qaStudent($this->world, '2552001');
    qaEnrol($student, $this->lecturer, $this->world);

    (new StudentEnrolmentWriter())->apply(signOutPlan([['staff' => '1200', 'reason' => LecturerSignOut::REASON]]));

    $form = Livewire::actingAs($student->user)->test(AddEvaluation::class, [
        'course_id'            => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'],
        'lecturer_id'          => $this->lecturer->lecturer_id,
    ]);

    foreach (range(1, 12) as $q) {
        $form->set("scores.{$q}", 4);
    }

    $form->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(DB::table('evaluation')->where('lecturer_id', $this->lecturer->lecturer_id)->count())->toBe(12);
});

it('uses the agreed minimums: 50 student sign-outs, 25 lecturer sign-outs', function () {
    $guard = ApplyGuard::fromConfig();

    $normal = [
        'removals' => 0, 'sp3_enrolments' => 0, 'sp3_session_students' => 0, 'clic_students' => 0,
        // Small enough that the percentages stay below the minimums.
        'sp3_active_students' => 1_000, 'sp3_active_lecturers' => 363,
    ];

    expect($guard->breaches($normal + ['sign_outs' => 50, 'lecturer_sign_outs' => 25]))->toBe([])
        ->and($guard->breaches($normal + ['sign_outs' => 51, 'lecturer_sign_outs' => 0]))->toHaveKey(ApplyGuard::SIGN_OUTS)
        ->and($guard->breaches($normal + ['sign_outs' => 0, 'lecturer_sign_outs' => 26]))->toHaveKey(ApplyGuard::LECTURER_SIGN_OUTS);
});

it('counts lecturer sign-outs and lecturers who can sign in', function () {
    qaLecturer($this->world, '1300')->user->forceFill(['deactivated_at' => now()])->save();

    $m = ApplyGuard::measure('1271', signOutPlan([['staff' => '1200', 'reason' => LecturerSignOut::REASON]]), []);

    expect($m['lecturer_sign_outs'])->toBe(1)
        ->and($m['sp3_active_lecturers'])->toBe(1);
});
