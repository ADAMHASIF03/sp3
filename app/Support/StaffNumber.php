<?php

namespace App\Support;

/**
 * The ONE rule for staff numbers.
 *
 * e-Campus pads staff numbers with zeros (0132, 00132); CLIC and anything that
 * passes through Excel does not (132). We store and compare the unpadded form.
 *
 *   "0132"  → "132"
 *   " 0700" → "700"
 *   "0000"  → "0"
 *   "S0132" → "S0132"   (not all digits — left alone apart from trim/uppercase)
 *
 * Use this everywhere a staff number enters the system: imports, login,
 * admin search. The Lecturer model applies it on write as a safety net.
 */
final class StaffNumber
{
    public static function normalize(?string $value): string
    {
        $v = strtoupper(trim((string) $value));
        $v = preg_replace('/\s+/', '', $v);

        if ($v !== '' && ctype_digit($v)) {
            $v = ltrim($v, '0');
            return $v === '' ? '0' : $v;
        }

        return $v;
    }
}
