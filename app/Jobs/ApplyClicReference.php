<?php

namespace App\Jobs;

use App\Models\ClicFetchRun;
use App\Support\Clic\ClicPreview;
use App\Support\Clic\ReferenceDataWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Apply reference data": writes faculties, programmes, academic session
 * rows, courses and course ↔ programme links from CLiC into SP3.
 *
 * It recomputes from CLiC and writes what CLiC has now. It does not refuse
 * when the counts moved since the preview (12 Nov 2026): this group only
 * inserts and updates — nothing is ever deleted — so a newer CLiC state is
 * the right one to write, and refusing just blocked admins during add/drop.
 * The result line records what was actually written.
 */
class ApplyClicReference implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Below REDIS_QUEUE_RETRY_AFTER (240 s). */
    public int $timeout = 200;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue('imports');
    }

    public function handle(): void
    {
        $run = ClicFetchRun::find($this->runId);

        if ($run === null || $run->reference_status !== ClicFetchRun::APPLY_QUEUED) {
            return;
        }

        $run->update(['reference_status' => ClicFetchRun::APPLY_RUNNING, 'reference_error' => null]);

        $fresh = ClicPreview::fromConfig()->reference($run->session_code);

        $written = (new ReferenceDataWriter())->apply($fresh['plan']);

        $run->update([
            'reference_status'     => ClicFetchRun::APPLY_DONE,
            'reference_result'     => $written,
            'reference_applied_at' => now(),
        ]);

        Log::info('CLiC reference data applied', ['run' => $run->id, 'session' => $run->session_code] + $written);
    }

    public function failed(?Throwable $e): void
    {
        ClicFetchRun::whereKey($this->runId)->update([
            'reference_status' => ClicFetchRun::APPLY_FAILED,
            'reference_error'  => Str::limit((string) $e?->getMessage(), 1000),
        ]);
    }
}
