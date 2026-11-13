<?php

namespace App\Support\Clic;

/**
 * The preview result of one fetch section: counts, the first rows of each
 * kind, and how many rows were skipped for each reason.
 *
 * Lists are capped so the report stays small enough to store in
 * clic_fetch_runs.report and render in one page; the counts are always exact.
 */
final class SectionReport
{
    public const LIST_CAP = 300;

    private int $new = 0;

    private int $updated = 0;

    private int $unchanged = 0;

    private int $skipped = 0;

    private int $removed = 0;

    /** @var list<array{key: string, action: string, fields: array<string, mixed>}> */
    private array $changes = [];

    /** @var array<string, int> action => rows seen (for the per-action cap) */
    private array $listed = [];

    /** @var list<array{key: string, kind: string, detail: string}> */
    private array $skippedRows = [];

    /** @var array<string, int> reason => count */
    private array $skipKinds = [];

    /** @var list<array{key: string, kind: string, detail: string}> */
    private array $flagRows = [];

    /** @var array<string, int> reason => count */
    private array $flagKinds = [];

    private ?string $note = null;

    public function __construct(private readonly string $label)
    {
    }

    /** @param array<string, ?string> $fields */
    public function added(string $key, array $fields): void
    {
        $this->new++;
        $this->pushChange($key, 'new', $fields);
    }

    /** @param array<string, array{from: ?string, to: ?string}> $diff */
    public function updated(string $key, array $diff): void
    {
        $this->updated++;
        $this->pushChange($key, 'updated', $diff);
    }

    public function unchanged(): void
    {
        $this->unchanged++;
    }

    /**
     * An SP3 row an apply WOULD delete. Only used where the spec allows it
     * (a dropped course with no lecturer choice and no evaluation).
     *
     * @param array<string, ?string> $fields
     */
    public function removed(string $key, array $fields = []): void
    {
        $this->removed++;
        $this->pushChange($key, 'remove', $fields);
    }

    public function skipped(string $key, string $kind, string $detail = ''): void
    {
        $this->skipped++;
        $this->skipKinds[$kind] = ($this->skipKinds[$kind] ?? 0) + 1;

        if (count($this->skippedRows) < self::LIST_CAP) {
            $this->skippedRows[] = ['key' => $key, 'kind' => $kind, 'detail' => $detail];
        }
    }

    /**
     * The row IS included, but something about it needs an admin's eye
     * (e.g. a student's CLiC email is already used by another account).
     */
    public function flagged(string $key, string $kind, string $detail = ''): void
    {
        $this->flagKinds[$kind] = ($this->flagKinds[$kind] ?? 0) + 1;

        if (count($this->flagRows) < self::LIST_CAP) {
            $this->flagRows[] = ['key' => $key, 'kind' => $kind, 'detail' => $detail];
        }
    }

    public function note(string $note): void
    {
        $this->note = $note;
    }

    /**
     * Fields whose value differs between SP3 (old) and CLiC (new).
     * Compared as trimmed strings; null and '' count as the same.
     *
     * @param  array<string, mixed> $old
     * @param  array<string, mixed> $new
     * @return array<string, array{from: ?string, to: ?string}>
     */
    public static function diff(array $old, array $new): array
    {
        $changed = [];

        foreach ($new as $field => $to) {
            $from = $old[$field] ?? null;
            $a    = trim((string) $from);
            $b    = trim((string) $to);

            if ($a !== $b) {
                $changed[$field] = ['from' => $a === '' ? null : $a, 'to' => $b === '' ? null : $b];
            }
        }

        return $changed;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        ksort($this->skipKinds);
        ksort($this->flagKinds);

        return [
            'label'        => $this->label,
            'new'          => $this->new,
            'updated'      => $this->updated,
            'unchanged'    => $this->unchanged,
            'skipped'      => $this->skipped,
            'removed'      => $this->removed,
            'skip_kinds'   => $this->skipKinds,
            'flag_kinds'   => $this->flagKinds,
            'changes'      => $this->changes,
            'skipped_rows' => $this->skippedRows,
            'flag_rows'    => $this->flagRows,
            'note'         => $this->note,
        ];
    }

    /**
     * Each action (new / updated / remove) gets its own LIST_CAP, so a few
     * removals are never hidden behind thousands of new enrolments.
     *
     * @param array<string, mixed> $fields
     */
    private function pushChange(string $key, string $action, array $fields): void
    {
        $this->listed[$action] = ($this->listed[$action] ?? 0) + 1;

        if ($this->listed[$action] <= self::LIST_CAP) {
            $this->changes[] = ['key' => $key, 'action' => $action, 'fields' => $fields];
        }
    }

}
