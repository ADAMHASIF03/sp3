<?php

namespace App\Support\Ecampus;

use App\Support\Clic\SectionReport;
use Illuminate\Support\Facades\DB;

/**
 * Which e-Campus emails SP3 can store. users.email is UNIQUE, so an email is
 * only taken when no other SP3 account has it and no earlier row of the same
 * import claimed it. Same rules as ClicPreview::usableEmail().
 */
final class EmailClaims
{
    /** @var array<string, int> SP3 email => users.id */
    private array $owners;

    /** @var array<string, string> email => key of the row that claimed it in this import */
    private array $claimedBy = [];

    public function __construct()
    {
        $this->owners = DB::table('users')
            ->whereNotNull('email')->where('email', '<>', '')
            ->pluck('id', 'email')
            ->mapWithKeys(fn ($id, $email) => [strtolower(trim((string) $email)) => (int) $id])
            ->all();
    }

    /**
     * The email if SP3 can store it for this person, else null (flagged on
     * the report). A blank email is null without a flag: the caller decides
     * whether a missing email matters.
     */
    public function usable(SectionReport $report, string $key, ?string $raw, ?int $ownUserId): ?string
    {
        $email = strtolower(trim((string) $raw));

        if ($email === '') {
            return null;
        }

        if (strlen($email) > 191 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $report->flagged($key, 'Invalid email', $email);

            return null;
        }

        $owner = $this->owners[$email] ?? null;

        if ($owner !== null && $owner !== $ownUserId) {
            $report->flagged($key, 'Email used by another SP3 account', $email);

            return null;
        }

        if (isset($this->claimedBy[$email])) {
            $report->flagged($key, 'Same email as another row in the file', "{$email} (also {$this->claimedBy[$email]})");

            return null;
        }

        $this->claimedBy[$email] = $key;

        return $email;
    }
}
