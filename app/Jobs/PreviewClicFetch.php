<?php

namespace App\Jobs;

use App\Models\ClicFetchRun;
use App\Support\Clic\ApplyGuard;
use App\Support\Clic\ClicPreview;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds the "Fetch from CLiC" preview off the web request, on the
 * "imports" queue (its own worker in docker-compose.yml, so a fetch never
 * delays login-code emails on "default" or PDFs on "reports").
 *
 * Read-only: it reads CLiC and SP3 and writes only the report onto its own
 * clic_fetch_runs row — including report['guard'] (see ApplyGuard).
 */
class PreviewClicFetch implements ShouldQueue
{
    use Queueable;

    /** A failed preview is shown to the admin, who simply runs it again. */
    public int $tries = 1;

    /** Below REDIS_QUEUE_RETRY_AFTER (240 s) so Redis never re-hands a running job. */
    public int $timeout = 200;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue('imports');
    }

    public function handle(): void
    {
        $run = ClicFetchRun::find($this->runId);

        // Gone, or already picked up by another worker.
        if ($run === null || $run->status !== ClicFetchRun::STATUS_QUEUED) {
            return;
        }

        $run->update(['status' => ClicFetchRun::STATUS_RUNNING, 'started_at' => now()]);

        $preview = ClicPreview::fromConfig();
        $report  = $preview->run($run->session_code);

        // The removals / sign-outs shown here are the only ones an apply of
        // this run may carry out, and any limit crossed is shown as a warning.
        $report['guard'] = ApplyGuard::fromConfig()->forPreview($run->session_code, $preview->plan(), $report['sections']);

        $run->update([
            'status'      => ClicFetchRun::STATUS_PREVIEWED,
            'report'      => $report,
            'finished_at' => now(),
        ]);
    }

    public function failed(?Throwable $e): void
    {
        ClicFetchRun::whereKey($this->runId)->update([
            'status'      => ClicFetchRun::STATUS_FAILED,
            // Shown to the admin on the page. PDO messages name the host and
            // user but never the password.
            'error'       => Str::limit((string) $e?->getMessage(), 1000),
            'finished_at' => now(),
        ]);
    }
}
