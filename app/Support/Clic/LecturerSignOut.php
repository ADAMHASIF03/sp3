<?php

namespace App\Support\Clic;

use App\Support\StaffNumber;

/**
 * Which SP3 lecturers the CLiC fetch signs out, or back in (agreed 2 Dec
 * 2026). Pure: the caller reads CLiC and SP3 and passes the rows in.
 *
 * A lecturer who left UIS is tagged to nothing in CLiC, so the teaching tags
 * never show them. Their CLiC users.isActive is the only sign, hence this
 * separate check over every SP3 lecturer:
 *
 *   CLiC isActive N  → sign out (users.deactivated_at, reason REASON) —
 *                      unless CLiC also tags them to teach in this session:
 *                      CLiC contradicts itself, so flag and change nothing
 *   CLiC isActive Y  → switch back on, but ONLY a sign-out the fetch made
 *                      (reason starting "CLiC:"); an admin's is never undone
 *   not in CLiC      → flag, change nothing ("not found" is not "left":
 *                      e-Campus-only lecturers, typos)
 *   unclear in CLiC  → flag, change nothing (blank status, or the same
 *                      staff number twice with different statuses)
 *   role ≠ Lecturer  → never touched
 *
 * Signing out only stops sign-in and new picks (search, pool): evaluations
 * stay, and a student who already chose the lecturer can still evaluate them.
 */
final class LecturerSignOut
{
    /** users.deactivated_reason the fetch writes; reactivation looks for the "CLiC:" prefix. */
    public const REASON = 'CLiC: inactive';

    private const FETCH_PREFIX = 'CLiC:';

    /**
     * @param  iterable<array{staff_no: ?string, is_active: ?string}> $clicStaff ClicReader::staffStatuses()
     * @param  iterable<array<string, mixed>|object>                  $sp3       lecturers + users: staff_number, name, users_id, role, deactivated_at, deactivated_reason
     * @param  array<string, true>                                    $tagged    normalised staff numbers CLiC tags to teach in this session
     * @return array{
     *     deactivate: list<array{staff: string, name: ?string, reason: string}>,
     *     reactivate: list<array{staff: string, name: ?string}>,
     *     flags: list<array{staff: string, kind: string, detail: string}>,
     *     unchanged: int
     * }
     */
    public static function decide(iterable $clicStaff, iterable $sp3, array $tagged, string $sessionCode): array
    {
        $status = self::clicStatuses($clicStaff);
        $out    = ['deactivate' => [], 'reactivate' => [], 'flags' => [], 'unchanged' => 0];

        foreach ($sp3 as $row) {
            $row = (array) $row;

            if (($row['role'] ?? null) !== 'Lecturer' || empty($row['users_id'])) {
                continue;
            }

            $staff  = StaffNumber::normalize($row['staff_number'] ?? null);
            $name   = isset($row['name']) ? (string) $row['name'] : null;
            $signedOut = ! empty($row['deactivated_at']);

            if ($staff === '') {
                continue;
            }

            $clic = $status[$staff] ?? null;

            if ($clic === null) {
                self::flag($out, $staff, 'Not found in CLiC — left as it is', (string) $name);
                continue;
            }

            if ($clic === 'CONFLICT') {
                self::flag($out, $staff, 'CLiC has this staff number twice, active and inactive — left as it is', (string) $name);
                continue;
            }

            if ($clic === 'N') {
                if (isset($tagged[$staff])) {
                    self::flag($out, $staff, "Inactive in CLiC but tagged to teach in {$sessionCode} — left as it is", (string) $name);
                } elseif (! $signedOut) {
                    $out['deactivate'][] = ['staff' => $staff, 'name' => $name, 'reason' => self::REASON];
                } else {
                    $out['unchanged']++;
                }

                continue;
            }

            if ($clic === 'Y') {
                if ($signedOut && self::signedOutByFetch($row['deactivated_reason'] ?? null)) {
                    $out['reactivate'][] = ['staff' => $staff, 'name' => $name];
                } else {
                    $out['unchanged']++;
                }

                continue;
            }

            self::flag($out, $staff, 'No clear status in CLiC — left as it is', (string) $name);
        }

        return $out;
    }

    /** True when the fetch, not an admin, made this sign-out. */
    public static function signedOutByFetch(?string $reason): bool
    {
        return str_starts_with((string) $reason, self::FETCH_PREFIX);
    }

    /**
     * Normalised staff number => 'Y' | 'N' | 'UNCLEAR' | 'CONFLICT'.
     *
     * @param  iterable<array{staff_no: ?string, is_active: ?string}> $clicStaff
     * @return array<string, string>
     */
    private static function clicStatuses(iterable $clicStaff): array
    {
        $out = [];

        foreach ($clicStaff as $r) {
            $staff = StaffNumber::normalize($r['staff_no'] ?? null);

            if ($staff === '') {
                continue;
            }

            $value = strtoupper(trim((string) ($r['is_active'] ?? '')));
            $value = in_array($value, ['Y', 'N'], true) ? $value : 'UNCLEAR';

            if (isset($out[$staff]) && $out[$staff] !== $value) {
                $out[$staff] = 'CONFLICT';
                continue;
            }

            $out[$staff] = $value;
        }

        return $out;
    }

    /** @param array{flags: list<array{staff: string, kind: string, detail: string}>} $out */
    private static function flag(array &$out, string $staff, string $kind, string $detail): void
    {
        $out['flags'][] = ['staff' => $staff, 'kind' => $kind, 'detail' => $detail];
    }
}
