<?php

namespace App\Support;

use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * Issues and checks the 6-digit codes used for first login and password reset.
 *
 * Design notes, because these are the parts that matter if anyone audits this:
 *
 *  - The code is never stored. Only hash_hmac('sha256', $code, APP_KEY) is.
 *    Reading the database gives you nothing you can type into the form.
 *  - Only the NEWEST outstanding code for a (user, purpose) can be verified.
 *    Issuing voids every earlier one, so a code from an old email is dead.
 *  - Three independent limits: 10-minute expiry, 5 wrong attempts per code,
 *    and 5 codes per hour with a 60-second gap. The per-attempt limit stops
 *    guessing; the per-hour limit stops using the system as a mail bomb.
 *  - Failure is returned, not thrown. Callers get a LoginCodeStatus and decide
 *    the wording.
 *
 * Do not read or write the login_codes table anywhere else.
 */
class LoginCodeService
{
    public const PURPOSE_ACTIVATE = 'activate';
    public const PURPOSE_RESET    = 'reset';

    public const PURPOSES = [self::PURPOSE_ACTIVATE, self::PURPOSE_RESET];

    public const LENGTH                  = 6;
    public const TTL_MINUTES             = 10;
    public const MAX_ATTEMPTS            = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_PER_HOUR            = 5;

    /**
     * Create a code for this user. Does NOT send it — see issueAndSend().
     *
     * The returned code is plaintext and exists only in memory.
     */
    public function issue(User $user, string $purpose, ?string $ip = null): LoginCodeIssue
    {
        $this->assertPurpose($purpose);

        // A code with nowhere to go is worse than no code — the user would sit
        // waiting for an email that can never arrive.
        if (blank($user->email)) {
            return new LoginCodeIssue(LoginCodeStatus::NoEmail);
        }

        $now = Carbon::now();

        $recent = LoginCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', $now->copy()->subHour())
            ->orderByDesc('id')
            ->get();

        // Hourly cap first: if they are over it, the cooldown message would be
        // misleading (waiting 60s would not help).
        if ($recent->count() >= self::MAX_PER_HOUR) {
            $oldest = $recent->last();

            return new LoginCodeIssue(
                LoginCodeStatus::HourlyLimitReached,
                null,
                $this->secondsUntil($now, $oldest->created_at->copy()->addHour()),
            );
        }

        $latest = $recent->first();

        if ($latest && $latest->created_at->gt($now->copy()->subSeconds(self::RESEND_COOLDOWN_SECONDS))) {
            return new LoginCodeIssue(
                LoginCodeStatus::CooldownActive,
                null,
                $this->secondsUntil($now, $latest->created_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS)),
            );
        }

        $code = $this->generateCode();

        DB::transaction(function () use ($user, $purpose, $code, $ip, $now) {
            // Newest code wins. Anything still outstanding is retired here so
            // there is never more than one code a user could type in.
            LoginCode::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->outstanding()
                ->update(['voided_at' => $now, 'updated_at' => $now]);

            LoginCode::create([
                'user_id'    => $user->id,
                'purpose'    => $purpose,
                'code_hash'  => $this->hash($code),
                'sent_to'    => $user->email,
                'request_ip' => $ip,
                'expires_at' => $now->copy()->addMinutes(self::TTL_MINUTES),
            ]);
        });

        return new LoginCodeIssue(LoginCodeStatus::Ok, $code);
    }

    /**
     * Issue a code and queue the email. This is what the login screens call.
     *
     * The returned LoginCodeIssue still carries the plaintext code — callers
     * must ignore it. It is exposed only so tests can assert on it.
     */
    public function issueAndSend(User $user, string $purpose, ?string $ip = null): LoginCodeIssue
    {
        $issue = $this->issue($user, $purpose, $ip);

        if ($issue->ok()) {
            Mail::to($user->email)->send(
                new LoginCodeMail($user->name ?? '', $issue->code, $purpose)
            );
        }

        return $issue;
    }

    /**
     * Check a code the user typed. On success the code is consumed and cannot
     * be used again.
     */
    public function verify(User $user, string $purpose, string $code): LoginCodeStatus
    {
        $this->assertPurpose($purpose);

        // People paste "123 456" or "123-456" out of the email.
        $code = preg_replace('/\D/', '', $code) ?? '';

        $record = LoginCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->outstanding()
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return LoginCodeStatus::NoCode;
        }

        if ($record->expires_at->isPast()) {
            return LoginCodeStatus::Expired;
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            return LoginCodeStatus::TooManyAttempts;
        }

        // Count the attempt before comparing, so a crash mid-check still costs
        // the attacker a try.
        $record->increment('attempts');

        if (! hash_equals($record->code_hash, $this->hash($code))) {
            if ($record->attempts >= self::MAX_ATTEMPTS) {
                // Budget spent — burn it rather than leave it sitting there for
                // a slower brute-force run.
                $record->forceFill(['voided_at' => now()])->save();

                return LoginCodeStatus::TooManyAttempts;
            }

            return LoginCodeStatus::Invalid;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return LoginCodeStatus::Ok;
    }

    /**
     * Retire any outstanding codes for a user — call this after a successful
     * password change so a code still in someone's inbox is dead.
     */
    public function revokeAll(User $user, ?string $purpose = null): int
    {
        return LoginCode::query()
            ->where('user_id', $user->id)
            ->when($purpose, fn ($q) => $q->where('purpose', $purpose))
            ->outstanding()
            ->update(['voided_at' => now(), 'updated_at' => now()]);
    }

    /**
     * "ah•••@uis.edu.my" — enough for the user to recognise their own mailbox,
     * not enough for someone else to learn it from the login screen.
     */
    public static function maskEmail(?string $email): ?string
    {
        $email = trim((string) $email);

        if ($email === '' || ! str_contains($email, '@')) {
            return null;
        }

        [$local, $domain] = explode('@', $email, 2);

        if ($local === '') {
            return null;
        }

        $keep = mb_strlen($local) <= 2 ? 1 : 2;

        return mb_substr($local, 0, $keep) . str_repeat('•', 3) . '@' . $domain;
    }

    protected function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), self::LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * APP_KEY as the HMAC key means codes from one environment can never be
     * verified in another, and rotating the key invalidates every outstanding
     * code — both of which are what we want.
     */
    protected function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /** Whole seconds from $now to $target, never negative. */
    protected function secondsUntil(Carbon $now, Carbon $target): int
    {
        return max(1, $target->getTimestamp() - $now->getTimestamp());
    }

    protected function assertPurpose(string $purpose): void
    {
        if (! in_array($purpose, self::PURPOSES, true)) {
            throw new InvalidArgumentException("Unknown login code purpose [{$purpose}].");
        }
    }
}
