<?php

namespace App\Support;

/**
 * Every outcome LoginCodeService can produce.
 *
 * The service returns one of these instead of throwing, so the Livewire
 * components in Phase C decide the wording and which field the error lands on.
 * message() is the default English text; override it per screen where a
 * friendlier phrasing fits.
 */
enum LoginCodeStatus: string
{
    /* ---- issuing ---- */
    case NoEmail             = 'no_email';
    case CooldownActive      = 'cooldown_active';
    case HourlyLimitReached  = 'hourly_limit_reached';

    /* ---- verifying ---- */
    case NoCode              = 'no_code';
    case Expired             = 'expired';
    case Invalid             = 'invalid';
    case TooManyAttempts     = 'too_many_attempts';

    /* ---- both ---- */
    case Ok                  = 'ok';

    public function ok(): bool
    {
        return $this === self::Ok;
    }

    /**
     * Whether the user should be sent back to request a fresh code rather than
     * retyping the one they have.
     */
    public function needsNewCode(): bool
    {
        return in_array($this, [self::NoCode, self::Expired, self::TooManyAttempts], true);
    }

    public function message(): string
    {
        return match ($this) {
            self::Ok                 => __('Verified.'),
            self::NoEmail            => __('There is no email address on your account. Please contact the system administrator.'),
            self::CooldownActive     => __('Please wait a moment before requesting another code.'),
            self::HourlyLimitReached => __('Too many codes have been requested for this account. Please try again later.'),
            self::NoCode             => __('No verification code is waiting. Please request a new one.'),
            self::Expired            => __('That code has expired. Please request a new one.'),
            self::Invalid            => __('That code is not correct.'),
            self::TooManyAttempts    => __('Too many incorrect attempts. Please request a new code.'),
        };
    }
}
