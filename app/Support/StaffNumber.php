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
 *
 * display() is the opposite direction, for printing only: the department
 * report the KJ submits shows 4-digit staff numbers (0135), so reports pad
 * numeric values back to 4 digits. Never store or compare the display form.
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

    /**
     * Staff number as printed on reports: numeric values padded to at least
     * DISPLAY_WIDTH digits ("135" → "0135"); longer or non-numeric values
     * unchanged; empty → "".
     */
    public static function display(?string $value): string
    {
        $v = self::normalize($value);

        if ($v !== '' && ctype_digit($v)) {
            return str_pad($v, self::DISPLAY_WIDTH, '0', STR_PAD_LEFT);
        }

        return $v;
    }

    /** Width of staff numbers on printed reports (UIS format, e.g. 0135). */
    public const DISPLAY_WIDTH = 4;
}
