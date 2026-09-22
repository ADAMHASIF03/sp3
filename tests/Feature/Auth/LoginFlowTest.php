<?php

use App\Livewire\Auth\Login;
use App\Mail\LoginCodeMail;
use App\Models\Lecturer;
use App\Models\LoginCode;
use App\Models\Student;
use App\Models\User;
use App\Support\LoginCodeService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
 * The login flow, end to end.
 *
 * "activate" = first login, no password yet.
 * "reset"    = forgot password on an account that has one.
 */

function flowUser(string $role, ?string $password, ?string $email = 'person@uis.edu.my'): User
{
    $user = User::create([
        'name'     => 'Test Person',
        'email'    => $email,
        'password' => $password,
    ]);

    $user->forceFill(['role' => $role])->save();

    return $user->fresh();
}

function flowStudent(?string $password = null, string $matric = '23BE02223'): User
{
    $user = flowUser('Student', $password, $matric . '@siswa.uis.edu.my');

    Student::create(['users_id' => $user->id, 'matric_number' => $matric]);

    return $user;
}

function flowLecturer(?string $password = null, string $staffNo = '0132'): User
{
    $user = flowUser('Lecturer', $password, 'lect' . $staffNo . '@uis.edu.my');

    Lecturer::create(['users_id' => $user->id, 'staff_number' => $staffNo]);

    return $user;
}

/** Pull the code out of the queued mail rather than the database. */
function flowSentCode(): string
{
    $code = null;

    Mail::assertQueued(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code) {
        $code = $mail->code;

        return true;
    });

    return $code;
}

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('login-ip|127.0.0.1');
});

/* ----------------------------------------------------------------- step 1 */

it('finds a student by matric number', function () {
    flowStudent('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify')
        ->assertHasNoErrors()
        ->assertSet('step', 'password');
});

it('finds a lecturer by staff number', function () {
    flowLecturer('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify')
        ->assertSet('step', 'password');
});

it('finds a lecturer by staff number with or without leading zeros', function (string $typed) {
    flowLecturer('Secret123');   // created as '0132', stored as '132'

    Livewire::test(Login::class)
        ->set('identifier', $typed)
        ->call('identify')
        ->assertSet('step', 'password');
})->with(['132', '0132', '00132']);

it('finds anyone by email, case insensitively', function () {
    flowUser('Admin', 'Secret123', 'admin@uis.edu.my');

    Livewire::test(Login::class)
        ->set('identifier', 'ADMIN@UIS.edu.my')
        ->call('identify')
        ->assertSet('step', 'password');
});

it('shows the masked email, never the full one', function () {
    flowStudent('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify')
        ->assertSet('maskedEmail', '23•••@siswa.uis.edu.my')
        ->assertDontSee('23be02223@siswa.uis.edu.my');
});

it('rejects an unknown identifier without moving on', function () {
    Livewire::test(Login::class)
        ->set('identifier', 'nobody-here')
        ->call('identify')
        ->assertHasErrors('identifier')
        ->assertSet('step', 'identify');
});

it('stops an account with no email from getting stuck waiting', function () {
    $user = flowUser('Lecturer', null, null);
    Lecturer::create(['users_id' => $user->id, 'staff_number' => '9999']);

    Livewire::test(Login::class)
        ->set('identifier', '9999')
        ->call('identify')
        ->assertHasErrors('identifier')
        ->assertSet('step', 'identify');

    Mail::assertNothingQueued();
});

/* ------------------------------------------------------- activation (no pw) */

it('emails a code when the account has no password', function () {
    flowStudent(null);

    Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify')
        ->assertSet('step', 'verify')
        ->assertSet('intent', LoginCodeService::PURPOSE_ACTIVATE)
        ->assertSet('codeVerified', false);

    Mail::assertQueued(LoginCodeMail::class);
});

it('walks a first login all the way through', function () {
    $user = flowStudent(null);

    $component = Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify');

    $component->set('code', flowSentCode())
        ->call('verifyCode')
        ->assertHasNoErrors()
        ->assertSet('step', 'set-password')
        ->assertSet('codeVerified', true);

    $component->set('password', 'Rahsia123')
        ->set('password_confirmation', 'Rahsia123')
        ->call('setPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('student.dashboard'));

    expect($user->fresh()->password)->not->toBeNull();
    $this->assertAuthenticatedAs($user->fresh());
});

it('kills the code once the password is set', function () {
    flowStudent(null);

    $component = Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify');

    $component->set('code', flowSentCode())->call('verifyCode')
        ->set('password', 'Rahsia123')
        ->set('password_confirmation', 'Rahsia123')
        ->call('setPassword');

    expect(LoginCode::outstanding()->count())->toBe(0);
});

it('rejects a wrong code and stays on the code screen', function () {
    flowStudent(null);

    Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify')
        ->set('code', '000000')
        ->call('verifyCode')
        ->assertHasErrors('code')
        ->assertSet('step', 'verify')
        ->assertSet('codeVerified', false);
});

/* --------------------------------------------------------------- sign in */

it('signs in with the right password', function () {
    $user = flowLecturer('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify')
        ->set('password', 'Secret123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('lecturer.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects the wrong password', function () {
    flowLecturer('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify')
        ->set('password', 'WrongPass1')
        ->call('login')
        ->assertHasErrors('password');

    $this->assertGuest();
});

it('sends an admin to the admin dashboard', function () {
    flowUser('Admin', 'Secret123', 'admin@uis.edu.my');

    Livewire::test(Login::class)
        ->set('identifier', 'admin@uis.edu.my')
        ->call('identify')
        ->set('password', 'Secret123')
        ->call('login')
        ->assertRedirect(route('admin.dashboard'));
});

/* -------------------------------------------------------- forgot password */

it('emails a reset code from the password screen', function () {
    flowLecturer('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify')
        ->call('forgotPassword')
        ->assertSet('step', 'verify')
        ->assertSet('intent', LoginCodeService::PURPOSE_RESET);

    Mail::assertQueued(LoginCodeMail::class, fn ($m) => $m->purpose === LoginCodeService::PURPOSE_RESET);
});

it('replaces the old password after a reset', function () {
    $user = flowLecturer('Secret123');
    $old  = $user->password;

    $component = Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify')
        ->call('forgotPassword');

    $component->set('code', flowSentCode())->call('verifyCode')
        ->set('password', 'BaharuSekali9')
        ->set('password_confirmation', 'BaharuSekali9')
        ->call('setPassword')
        ->assertHasNoErrors();

    expect($user->fresh()->password)->not->toBe($old);
    $this->assertAuthenticatedAs($user->fresh());
});

it('will not accept an activation code on the reset flow', function () {
    $user = flowLecturer('Secret123', '0140');

    // Purposes have separate buckets, so this code is live — but it is the
    // wrong kind, and the reset screen must refuse it.
    $activation = app(LoginCodeService::class)->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    Livewire::test(Login::class)
        ->set('identifier', '0140')
        ->call('identify')
        ->call('forgotPassword')
        ->set('code', $activation)
        ->call('verifyCode')
        ->assertHasErrors('code');
});

/* ------------------------------------------------------------- tampering */

it('locks the properties that decide authorization', function (string $property, mixed $value) {
    Livewire::test(Login::class)->set($property, $value);
})->throws(CannotUpdateLockedPropertyException::class)->with([
    ['step', 'set-password'],
    ['codeVerified', true],
    ['resolvedUserId', 1],
    ['intent', 'reset'],
]);

it('refuses setPassword when no code was verified', function () {
    Livewire::test(Login::class)->call('setPassword')->assertForbidden();
});

it('refuses login before an account is resolved', function () {
    Livewire::test(Login::class)->call('login')->assertForbidden();
});

it('refuses verifyCode before a code was sent', function () {
    Livewire::test(Login::class)->call('verifyCode')->assertForbidden();
});

it('clears everything when you start over', function () {
    flowStudent(null);

    Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify')
        ->call('back')
        ->assertSet('step', 'identify')
        ->assertSet('resolvedUserId', null)
        ->assertSet('codeVerified', false)
        ->assertSet('maskedEmail', null);
});

/* -------------------------------------------------------- password rules */

it('enforces the password rules', function (string $password) {
    flowStudent(null);

    $component = Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify');

    $component->set('code', flowSentCode())->call('verifyCode')
        ->set('password', $password)
        ->set('password_confirmation', $password)
        ->call('setPassword')
        ->assertHasErrors('password');
})->with([
    'too short'     => 'Ab1cde',
    'no uppercase'  => 'rahsia123',
    'no number'     => 'RahsiaBesar',
]);

it('rejects a mismatched confirmation', function () {
    flowStudent(null);

    $component = Livewire::test(Login::class)
        ->set('identifier', '23BE02223')
        ->call('identify');

    $component->set('code', flowSentCode())->call('verifyCode')
        ->set('password', 'Rahsia123')
        ->set('password_confirmation', 'Rahsia124')
        ->call('setPassword')
        ->assertHasErrors('password');
});

/* ------------------------------------------------------------ throttling */

it('locks an account out after five failed passwords', function () {
    flowLecturer('Secret123');

    $component = Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify');

    for ($i = 0; $i < 5; $i++) {
        $component->set('password', 'Wrong' . $i . 'aaa')->call('login');
    }

    // Sixth attempt is refused even though this one is correct.
    $component->set('password', 'Secret123')->call('login')->assertHasErrors('password');

    $this->assertGuest();
});

it('does not charge the rate limiter for a successful sign in', function () {
    $user = flowLecturer('Secret123');

    Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify')
        ->set('password', 'Secret123')
        ->call('login');

    expect(RateLimiter::attempts('login|uid:' . $user->id))->toBe(0)
        ->and(RateLimiter::attempts('login-ip|127.0.0.1'))->toBe(0);
});

it('keys the account limit on the account, not the address', function () {
    $user = flowLecturer('Secret123');

    $component = Livewire::test(Login::class)
        ->set('identifier', '0132')
        ->call('identify');

    $component->set('password', 'Wrong111a')->call('login');

    // The bucket must not contain an IP — otherwise rotating addresses buys a
    // fresh set of guesses against the same account.
    expect(RateLimiter::attempts('login|uid:' . $user->id))->toBe(1);
});
