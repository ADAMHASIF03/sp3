<?php

namespace App\Support\Ecampus;


/**
 * Reads an e-Campus CSV export into plain rows keyed by column name.
 *
 * Same tolerance as the other imports on the page: a UTF-8 BOM, comma /
 * semicolon / tab delimiters, header names in any case. Values are trimmed;
 * '' becomes null. Wholly blank lines are dropped. Columns that are not
 * listed in $required or $optional are ignored, never passed on.
 */
final class CsvRows
{
    /**
     * @param  list<string> $required header names that must be present
     * @param  list<string> $optional header names that may be present
     * @return array{columns: array<string, true>, rows: list<array{line: int, data: array<string, ?string>}>}
     *
     * @throws CsvFileError when the file cannot be read or a required column is missing
     */
    public static function read(string $path, array $required, array $optional = []): array
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new CsvFileError('The file could not be read.');
        }

        try {
            $first = fgets($handle);

            if ($first === false) {
                throw new CsvFileError('The file is empty.');
            }

            $first     = (string) preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = collect([',', ';', "\t"])->sortByDesc(fn ($d) => substr_count($first, $d))->first();
            $header    = array_map(
                fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\"'")),
                str_getcsv(rtrim($first, "\r\n"), $delimiter, '"', ''),
            );

            $index   = array_flip($header);
            $missing = array_values(array_filter($required, fn ($c) => ! isset($index[$c])));

            if ($missing !== []) {
                throw new CsvFileError('Missing column(s): ' . implode(', ', $missing) . '. Download the template for the exact header.');
            }

            $wanted  = array_values(array_filter(array_merge($required, $optional), fn ($c) => isset($index[$c])));
            $rows    = [];
            $line    = 1;

            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $line++;
                $data = [];

                foreach ($wanted as $column) {
                    $value         = trim((string) ($row[$index[$column]] ?? ''));
                    $data[$column] = $value === '' ? null : $value;
                }

                if (array_filter($data, fn ($v) => $v !== null) === []) {
                    continue;
                }

                $rows[] = ['line' => $line, 'data' => $data];
            }

            return ['columns' => array_fill_keys($wanted, true), 'rows' => $rows];
        } finally {
            fclose($handle);
        }
    }
}
