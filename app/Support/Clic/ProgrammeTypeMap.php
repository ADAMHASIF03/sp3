<?php

namespace App\Support\Clic;

/**
 * CLiC programme level + study mode → SP3 programme_types.code.
 *
 *   ASASI   + FT → ASASI-FT        DIPLOMA + PT → DD-PT
 *   IJAZAH  + FT → DD-FT           anything not in the map → null (excluded)
 *
 * The map itself lives in config/evaluation.php (programme_type_map).
 * Pure logic, no database — unit tested in tests/Unit/ProgrammeTypeMapTest.php.
 */
final class ProgrammeTypeMap
{
    /** @var array<string, array<string, string>> */
    private readonly array $map;

    /** @var list<string> */
    private readonly array $levels;

    /**
     * @param array<string, array<string, string>> $map    level => [mode => type code]
     * @param list<string>                         $levels levels in scope
     */
    public function __construct(array $map, array $levels)
    {
        $normalised = [];

        foreach ($map as $level => $modes) {
            foreach ($modes as $mode => $typeCode) {
                $normalised[self::key($level)][self::key($mode)] = $typeCode;
            }
        }

        $this->map    = $normalised;
        $this->levels = array_map(self::key(...), $levels);
    }

    public static function fromConfig(): self
    {
        return new self(
            config('evaluation.programme_type_map', []),
            array_values(config('evaluation.clic_levels', [])),
        );
    }

    /** Exact match: DIPLOMA is in scope, DIPLOMA PASCASISWAZAH is not. */
    public function levelInScope(?string $level): bool
    {
        return in_array(self::key($level), $this->levels, true);
    }

    /** SP3 programme_types.code, or null when this level + mode is not evaluated. */
    public function typeCodeFor(?string $level, ?string $studyMode): ?string
    {
        if (! $this->levelInScope($level)) {
            return null;
        }

        return $this->map[self::key($level)][self::key($studyMode)] ?? null;
    }

    private static function key(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }
}
