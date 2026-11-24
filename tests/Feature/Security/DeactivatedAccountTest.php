<?php

use App\Livewire\Auth\Login;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| users.deactivated_at — set by the CLiC fetch when a student has left
| (QUIT, DEFERRED, GRADUATED…). Such an account must not sign in by any path
| and must not stay signed in. A NULL password is NOT enough: the first-login
| code flow would let them straight back in.
*/

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('login-ip|127.0.0.1');
});

function deactivatedStudent(?string $password = 'Secret123', string $matric = '2552999'): User
{
    $user = qaUser('Student', "{$matric}@siswa.uis.edu.my", $password ?? '');
    Student::create(['users_id' => $user->id, 'matric_number' => $matric]);

    $user->forceFill(['deactivated_at' => now(), 'deactivated_reason' => 'CLiC: QUIT'])->save();

    return $user->fresh();
}

it('refuses a deactivated account at the first step and sends no code', function () {
    deactivatedStudent(password: null);

    Livewire::test(Login::class)
        ->set('identifier', '2552999')
        ->call('identify')
        ->assertHasErrors('identifier')
        ->assertSet('resolvedUserId', null)
        ->assertSet('step', 'identify');

    Mail::assertNothingQueued();
});

it('refuses a deactivated account found by email too', function () {
    deactivatedStudent();

    Livewire::test(Login::class)
        ->set('identifier', '2552999@siswa.uis.edu.my')
        ->call('identify')
        ->assertHasErrors('identifier')
        ->assertSet('resolvedUserId', null);
});

it('refuses the password when the account was deactivated after it was identified', function () {
    $user = qaUser('Student', '2552998@siswa.uis.edu.my', 'Secret123');
    Student::create(['users_id' => $user->id, 'matric_number' => '2552998']);

    $login = Livewire::test(Login::class)
        ->set('identifier', '2552998')
        ->call('identify')
        ->assertSet('step', 'password');

    // The fetch switches the account off while the login page is open.
    $user->forceFill(['deactivated_at' => now()])->save();

    $login->set('password', 'Secret123')
        ->call('login')
        ->assertForbidden();

    $this->assertGuest();
});

it('signs out an account that is deactivated while signed in', function () {
    $admin = qaUser('Admin');
    $this->actingAs($admin);

    $admin->forceFill(['deactivated_at' => now()])->save();

    $this->get(route('admin.import.clic'))->assertRedirect(route('home'));
    $this->assertGuest();
});

it('cannot deactivate or reactivate through mass assignment', function () {
    $user = User::create([
        'name'               => 'Someone',
        'email'              => 'someone@uis.edu.my',
        'deactivated_at'     => now(),
        'deactivated_reason' => 'nope',
    ]);

    expect($user->fresh()->deactivated_at)->toBeNull()
        ->and($user->fresh()->deactivated_reason)->toBeNull();
});
