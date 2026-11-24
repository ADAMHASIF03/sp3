<?php

namespace App\Support;

/**
 * One rule for comparing matric numbers from any source (CSV, CLiC).
 *
 * Same normalisation as ImportCsv::normalizeKey(): upper-case, trimmed,
 * double spaces collapsed, en/em dashes turned into a hyphen.
 * (ImportCsv still has its own private copy; it can switch to this later.)
 */
final class MatricNumber
{
    public static function normalize(?string $value): string
    {
        $value = strtoupper(trim((string) $value));
        $value = (string) preg_replace('/\s+/', ' ', $value);

        return str_replace(['–', '—'], '-', $value);
    }
}
