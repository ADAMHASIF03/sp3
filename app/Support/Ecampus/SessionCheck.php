<?php

namespace App\Support\Ecampus;


/**
 * The session is picked on the page, not read from the file. An optional
 * session_code column is only a check: the easiest week-11 mistake is
 * uploading last semester's export, and this stops it before any preview.
 */
final class SessionCheck
{
    /**
     * @param list<array{line: int, data: array<string, ?string>}> $rows
     *
     * @throws CsvFileError naming the first rows that are for another session
     */
    public static function assertRowsMatch(array $rows, string $sessionCode): void
    {
        $wrong = [];

        foreach ($rows as $r) {
            $code = strtoupper(trim((string) ($r['data']['session_code'] ?? '')));

            if ($code !== '' && $code !== $sessionCode) {
                $wrong[] = "row {$r['line']} ({$code})";
            }
        }

        if ($wrong !== []) {
            throw new CsvFileError(sprintf(
                '%d row(s) are for another session than %s: %s%s. Check you picked the right session and uploaded the right export. Nothing was read.',
                count($wrong),
                $sessionCode,
                implode(', ', array_slice($wrong, 0, 5)),
                count($wrong) > 5 ? ', …' : '',
            ));
        }
    }
}
