<?php

namespace App\Mail;

use App\Support\LoginCodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The verification code email. Bilingual (BM first, then English) because
 * staff and students read both, and the code itself is language-neutral.
 *
 * Deliberately takes plain strings, not a User model: the job payload gets
 * serialised into the queue, and a model would be re-fetched at send time
 * (and would blow up if the row had changed). Strings are also easier to
 * reason about when the payload is sitting in Redis.
 *
 * Note the code is in that payload in plaintext for the few seconds between
 * queueing and sending. That is the same trade Laravel's own password reset
 * makes; it matters only if someone can read the queue, in which case they
 * have bigger access already.
 */
class LoginCodeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $code,
        public string $purpose,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kod Pengesahan / Verification Code — e-Soal Selidik UIS',
        );
    }

    public function content(): Content
    {
        $isReset = $this->purpose === LoginCodeService::PURPOSE_RESET;

        return new Content(
            view: 'mail.login-code',
            text: 'mail.login-code-text',
            with: [
                'name'     => trim($this->name) !== '' ? trim($this->name) : null,
                'code'     => $this->code,
                'minutes'  => LoginCodeService::TTL_MINUTES,
                'actionBm' => $isReset ? 'menetapkan semula kata laluan' : 'mengaktifkan akaun',
                'actionEn' => $isReset ? 'reset your password' : 'activate your account',
            ],
        );
    }
}
