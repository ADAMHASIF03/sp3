<?php

use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use App\Support\LoginCodeService;
use App\Support\LoginCodeStatus;
use Illuminate\Support\Facades\Mail;

/*
 * Helpers are prefixed so they cannot collide with another test file's
 * globals — Pest loads every test file into the same scope.
 */

function loginCodeUser(?string $email = 'user@uis.edu.my'): User
{
    $user = User::create([
        'name'     => 'Test User',
        'email'    => $email,
        'password' => null,
    ]);

    $user->forceFill(['role' => 'Lecturer'])->save();

    return $user->fresh();
}

function loginCodeService(): LoginCodeService
{
    return new LoginCodeService();
}

/** A different six-digit code from the one given. */
function otherThan(string $code): string
{
    return str_pad((string) ((((int) $code) + 1) % 1000000), 6, '0', STR_PAD_LEFT);
}

/* ------------------------------------------------------------------ issuing */

it('issues a six digit code', function () {
    $issue = loginCodeService()->issue(loginCodeUser(), LoginCodeService::PURPOSE_ACTIVATE);

    expect($issue->ok())->toBeTrue()
        ->and($issue->code)->toMatch('/^\d{6}$/');
});

it('never stores the code itself', function () {
    $user  = loginCodeUser();
    $issue = loginCodeService()->issue($user, LoginCodeService::PURPOSE_ACTIVATE);

    $row = LoginCode::where('user_id', $user->id)->sole();

    expect($row->code_hash)->not->toBe($issue->code)
        ->and($row->code_hash)->toHaveLength(64)
        ->and($row->getAttributes())->not->toContain($issue->code);
});

it('records where the code was sent', function () {
    $user = loginCodeUser('Lect@UIS.edu.my');

    loginCodeService()->issue($user, LoginCodeService::PURPOSE_ACTIVATE, '10.1.2.3');

    $row = LoginCode::where('user_id', $user->id)->sole();

    // User::email lowercases on save, so the audit column matches the mailbox.
    expect($row->sent_to)->toBe('lect@uis.edu.my')
        ->and($row->request_ip)->toBe('10.1.2.3')
        ->and($row->purpose)->toBe(LoginCodeService::PURPOSE_ACTIVATE);
});

it('refuses to issue when the account has no email', function () {
    $issue = loginCodeService()->issue(loginCodeUser(null), LoginCodeService::PURPOSE_ACTIVATE);

    expect($issue->status)->toBe(LoginCodeStatus::NoEmail)
        ->and($issue->code)->toBeNull()
        ->and(LoginCode::count())->toBe(0);
});

it('rejects an unknown purpose', function () {
    loginCodeService()->issue(loginCodeUser(), 'something-else');
})->throws(InvalidArgumentException::class);

/* ---------------------------------------------------------------- verifying */

it('accepts the correct code exactly once', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $code))->toBe(LoginCodeStatus::Ok)
        // Second use finds nothing outstanding — the code is spent.
        ->and($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $code))->toBe(LoginCodeStatus::NoCode);
});

it('ignores spaces and dashes pasted out of the email', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code  = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;
    $messy = substr($code, 0, 3) . ' - ' . substr($code, 3);

    expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $messy))->toBe(LoginCodeStatus::Ok);
});

it('rejects a wrong code and counts the attempt', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, otherThan($code)))->toBe(LoginCodeStatus::Invalid)
        ->and(LoginCode::where('user_id', $user->id)->sole()->attempts)->toBe(1);
});

it('will not verify a code issued for a different purpose', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    expect($svc->verify($user, LoginCodeService::PURPOSE_RESET, $code))->toBe(LoginCodeStatus::NoCode);
});

it('will not verify another user\'s code', function () {
    $mine   = loginCodeUser('mine@uis.edu.my');
    $theirs = loginCodeUser('theirs@uis.edu.my');
    $svc    = loginCodeService();

    $code = $svc->issue($theirs, LoginCodeService::PURPOSE_ACTIVATE)->code;

    expect($svc->verify($mine, LoginCodeService::PURPOSE_ACTIVATE, $code))->toBe(LoginCodeStatus::NoCode);
});

it('expires the code after ten minutes', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    $this->travel(LoginCodeService::TTL_MINUTES + 1)->minutes();

    expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $code))->toBe(LoginCodeStatus::Expired);
});

it('reports no code when none was ever issued', function () {
    expect(loginCodeService()->verify(loginCodeUser(), LoginCodeService::PURPOSE_ACTIVATE, '123456'))
        ->toBe(LoginCodeStatus::NoCode);
});

/* ------------------------------------------------------------- attempt limit */

it('burns the code after five wrong attempts', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code  = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;
    $wrong = otherThan($code);

    for ($i = 1; $i < LoginCodeService::MAX_ATTEMPTS; $i++) {
        expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $wrong))->toBe(LoginCodeStatus::Invalid);
    }

    // The attempt that spends the budget locks the code out...
    expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $wrong))->toBe(LoginCodeStatus::TooManyAttempts)
        ->and(LoginCode::where('user_id', $user->id)->sole()->voided_at)->not->toBeNull()
        // ...and the real code is dead too, so guessing cannot be resumed.
        ->and($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $code))->toBe(LoginCodeStatus::NoCode);
});

/* ----------------------------------------------------------------- rotation */

it('voids the previous code when a new one is issued', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $first = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    $this->travel(LoginCodeService::RESEND_COOLDOWN_SECONDS + 1)->seconds();

    $second = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    // Only the newest outstanding code is ever checked, so the old code is
    // compared against the new one and comes back Invalid (not NoCode). Either
    // way it is refused, which is the property that matters.
    expect($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $first))->toBe(LoginCodeStatus::Invalid)
        ->and($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $second))->toBe(LoginCodeStatus::Ok);
});

it('revokes outstanding codes on demand', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $code = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->code;

    expect($svc->revokeAll($user))->toBe(1)
        ->and($svc->verify($user, LoginCodeService::PURPOSE_ACTIVATE, $code))->toBe(LoginCodeStatus::NoCode);
});

/* --------------------------------------------------------------- throttling */

it('holds a resend for sixty seconds', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE);

    $again = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE);

    expect($again->status)->toBe(LoginCodeStatus::CooldownActive)
        ->and($again->code)->toBeNull()
        ->and($again->retryAfter)->toBeGreaterThan(0)
        ->and($again->retryAfter)->toBeLessThanOrEqual(LoginCodeService::RESEND_COOLDOWN_SECONDS)
        // A blocked resend must not kill the code already in their inbox.
        ->and(LoginCode::where('user_id', $user->id)->outstanding()->count())->toBe(1);
});

it('allows a resend once the cooldown passes', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE);

    $this->travel(LoginCodeService::RESEND_COOLDOWN_SECONDS + 1)->seconds();

    expect($svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->ok())->toBeTrue();
});

it('caps codes at five per hour', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    for ($i = 0; $i < LoginCodeService::MAX_PER_HOUR; $i++) {
        expect($svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE)->ok())->toBeTrue();
        $this->travel(LoginCodeService::RESEND_COOLDOWN_SECONDS + 1)->seconds();
    }

    $blocked = $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE);

    expect($blocked->status)->toBe(LoginCodeStatus::HourlyLimitReached)
        ->and($blocked->throttled())->toBeTrue()
        ->and($blocked->retryAfter)->toBeGreaterThan(0);
});

it('counts the hourly cap separately per purpose', function () {
    $user = loginCodeUser();
    $svc  = loginCodeService();

    for ($i = 0; $i < LoginCodeService::MAX_PER_HOUR; $i++) {
        $svc->issue($user, LoginCodeService::PURPOSE_ACTIVATE);
        $this->travel(LoginCodeService::RESEND_COOLDOWN_SECONDS + 1)->seconds();
    }

    // Being locked out of activation must not lock someone out of recovering
    // their account.
    expect($svc->issue($user, LoginCodeService::PURPOSE_RESET)->ok())->toBeTrue();
});

/* --------------------------------------------------------------------- mail */

it('queues the email on issueAndSend', function () {
    Mail::fake();

    $user  = loginCodeUser();
    $issue = loginCodeService()->issueAndSend($user, LoginCodeService::PURPOSE_ACTIVATE);

    expect($issue->ok())->toBeTrue();

    Mail::assertQueued(LoginCodeMail::class, function (LoginCodeMail $mail) use ($user, $issue) {
        return $mail->hasTo($user->email)
            && $mail->code === $issue->code
            && $mail->purpose === LoginCodeService::PURPOSE_ACTIVATE;
    });
});

it('sends nothing when issuing was throttled', function () {
    Mail::fake();

    $user = loginCodeUser();
    $svc  = loginCodeService();

    $svc->issueAndSend($user, LoginCodeService::PURPOSE_ACTIVATE);
    $svc->issueAndSend($user, LoginCodeService::PURPOSE_ACTIVATE);   // inside the cooldown

    Mail::assertQueuedCount(1);
});

it('sends nothing when the account has no email', function () {
    Mail::fake();

    loginCodeService()->issueAndSend(loginCodeUser(null), LoginCodeService::PURPOSE_ACTIVATE);

    Mail::assertNothingQueued();
});

/* ------------------------------------------------------------ email masking */

it('masks an email down to a recognisable stub', function (?string $input, ?string $expected) {
    expect(LoginCodeService::maskEmail($input))->toBe($expected);
})->with([
    ['ahmad.firdaus@uis.edu.my', 'ah•••@uis.edu.my'],
    ['ab@uis.edu.my',            'a•••@uis.edu.my'],
    ['a@uis.edu.my',             'a•••@uis.edu.my'],
    ['@uis.edu.my',              null],
    ['not-an-email',             null],
    ['',                         null],
    [null,                       null],
]);
