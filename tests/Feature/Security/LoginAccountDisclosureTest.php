<?php

use App\Livewire\Auth\Login;
use App\Models\Student;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/Fixtures.php';

/*
 | Login account disclosure (audit F5, ASVS 5.0.0 6.3.8, 25 Nov 2026).
 |
 | The first login step used to say "We could not find an account" for an
 | unknown number and "This account is no longer active" for a switched-off
 | one, so anyone could test which matric or staff numbers belong to former
 | students. Both now get the same message. (An active account still moves on
 | to the next step: that is the login flow itself, and accepted.)
 */

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('login-ip|127.0.0.1');
});

function ladIdentifyError(string $identifier): ?string
{
    return Livewire::test(Login::class)
        ->set('identifier', $identifier)
        ->call('identify')
        ->assertHasErrors('identifier')
        ->assertSet('step', 'identify')
        ->errors()->first('identifier');
}

it('gives an unknown number and a deactivated account the same answer', function () {
    $user = qaUser('Student', '2553001@siswa.uis.edu.my', 'Secret123');
    Student::create(['users_id' => $user->id, 'matric_number' => '2553001']);
    $user->forceFill(['deactivated_at' => now(), 'deactivated_reason' => 'CLiC: QUIT'])->save();

    $deactivated = ladIdentifyError('2553001');
    $unknown = ladIdentifyError('2553999');

    expect($deactivated)->toBe($unknown)
        ->and($unknown)->toContain('active account');

    Mail::assertNothingQueued();
});

it('still lets an active account continue to the password step', function () {
    $user = qaUser('Student', '2553002@siswa.uis.edu.my', 'Secret123');
    Student::create(['users_id' => $user->id, 'matric_number' => '2553002']);

    Livewire::test(Login::class)
        ->set('identifier', '2553002')
        ->call('identify')
        ->assertHasNoErrors()
        ->assertSet('step', 'password');
});
