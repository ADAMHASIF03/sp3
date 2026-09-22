<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Tracks the lifecycle of one queued PDF export.
 *
 * Why a class and not an inline Cache::put(): three call sites (the Livewire
 * trait, the job, the download controller) all need to agree on the cache key,
 * the storage path and the shape of the status payload. Same reason
 * EvaluationScoring exists.
 *
 * State lives in Redis (CACHE_STORE=redis), not the database — an export is
 * transient and self-expiring, and a dead entry should cost nothing to clean up.
 *
 * The status payload deliberately carries user_id. The export id travels to the
 * client, and a Livewire public property is client-writable, so ownership is
 * re-checked from THIS record on every read rather than trusted from the request.
 */
final class ReportExport
{
    public const QUEUE = 'reports';

    /** Long enough for a slow render plus the user walking away to get coffee. */
    public const TTL_MINUTES = 30;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_READY  = 'ready';
    public const STATUS_FAILED = 'failed';

    /** Files land on the `local` disk, which is storage/app — the storage-app volume. */
    public const DISK = 'local';

    /**
     * Exports one user may queue per minute. There is ONE reports worker, so a
     * single user queueing dozens of renders would make everyone else wait behind
     * them. Five a minute is far more than anyone clicking by hand needs.
     */
    public const MAX_PER_MINUTE = 5;

    /**
     * Spend one export from this user's per-minute budget.
     *
     * @return bool false when the budget is used up — do not queue.
     */
    public static function attempt(int $userId): bool
    {
        return RateLimiter::attempt(
            'report-export:' . $userId,
            self::MAX_PER_MINUTE,
            fn () => true,
            60,
        );
    }

    public static function newId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Export ids come back from the browser. Reject anything that is not a UUID
     * before it reaches a cache key or a filesystem path.
     */
    public static function isValidId(?string $id): bool
    {
        return $id !== null && Str::isUuid($id);
    }

    public static function key(string $id): string
    {
        return "report-export:{$id}";
    }

    public static function path(string $id): string
    {
        return "exports/{$id}.pdf";
    }

    public static function queued(string $id, int $userId, string $filename): void
    {
        Cache::put(self::key($id), [
            'status'     => self::STATUS_QUEUED,
            'user_id'    => $userId,
            'filename'   => $filename,
            'queued_at'  => now()->toIso8601String(),
        ], now()->addMinutes(self::TTL_MINUTES));
    }

    public static function ready(string $id): void
    {
        self::patch($id, ['status' => self::STATUS_READY, 'ready_at' => now()->toIso8601String()]);
    }

    /**
     * $reason is shown to the user, so it must stay generic — the real
     * exception goes to the log, not to a browser.
     */
    public static function failed(string $id, string $reason): void
    {
        self::patch($id, ['status' => self::STATUS_FAILED, 'reason' => $reason]);
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        if (! self::isValidId($id)) {
            return null;
        }

        return Cache::get(self::key($id));
    }

    /**
     * The only accessor the rest of the app should use: returns the record ONLY
     * if it exists and belongs to this user. Everything else is a miss, so a
     * guessed id is indistinguishable from an expired one.
     *
     * @return array<string,mixed>|null
     */
    public static function findForUser(string $id, int $userId): ?array
    {
        $record = self::find($id);

        if ($record === null || ($record['user_id'] ?? null) !== $userId) {
            return null;
        }

        return $record;
    }

    public static function forget(string $id): void
    {
        if (! self::isValidId($id)) {
            return;
        }

        Cache::forget(self::key($id));
        Storage::disk(self::DISK)->delete(self::path($id));
    }

    /** @param array<string,mixed> $attributes */
    private static function patch(string $id, array $attributes): void
    {
        $record = self::find($id);

        if ($record === null) {
            // Entry expired while the job was rendering. Nothing to update, and
            // the orphaned file gets swept by reports:prune-exports.
            return;
        }

        Cache::put(
            self::key($id),
            array_merge($record, $attributes),
            now()->addMinutes(self::TTL_MINUTES),
        );
    }
}
