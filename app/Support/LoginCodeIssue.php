<?php

namespace App\Support;

/**
 * Result of asking LoginCodeService for a code.
 *
 * $code is populated ONLY on success and only long enough to be put in an
 * email. Never persist it, never put it in a Livewire public property, never
 * log it.
 */
final readonly class LoginCodeIssue
{
    public function __construct(
        public LoginCodeStatus $status,
        public ?string $code = null,
        /** Seconds until the caller may try again — 0 when not throttled. */
        public int $retryAfter = 0,
    ) {}

    public function ok(): bool
    {
        return $this->status->ok();
    }

    public function throttled(): bool
    {
        return in_array(
            $this->status,
            [LoginCodeStatus::CooldownActive, LoginCodeStatus::HourlyLimitReached],
            true
        );
    }

    public function message(): string
    {
        if ($this->status === LoginCodeStatus::CooldownActive) {
            return __('Please wait :seconds seconds before requesting another code.', [
                'seconds' => $this->retryAfter,
            ]);
        }

        return $this->status->message();
    }
}
