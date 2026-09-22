<?php

namespace App\Jobs;

use App\Support\ReportExport;
use App\Support\ReportPdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renders a report to PDF, off the web request: a single evaluation report
 * (portrait) or a faculty/department summary list (landscape).
 *
 * WHY THIS EXISTS
 * ---------------
 * Browsershot launches a headless Chromium that peaks around 150-300 MB and
 * takes 10-30 s. Running that inside exportToPdf() held a PHP-FPM worker for
 * the whole render. With pm.max_children = 40 and an evaluation window where
 * every HOD prints reports at once, a few dozen concurrent exports exhaust the
 * pool and the site stops responding for everyone — including students still
 * submitting. request_terminate_timeout = 300 means a wedged render holds its
 * worker for five minutes.
 *
 * CLAUDE.md states the invariant directly:
 *   "Browsershot NEVER runs in a web request. Always a queued job on the
 *    reports queue."
 *
 * WHAT GETS PASSED
 * ----------------
 * The already-built $data array and the view name, not rendered HTML and not
 * model instances:
 *
 *   - $data is a few KB. Rendered HTML is hundreds of KB per job in Redis.
 *   - Authorization and data assembly stay in the component, where the access
 *     rules live. DepartmentViewReport::buildReportData() merges department
 *     context into the parent's array, and that override is preserved for free.
 *   - Nothing is re-queried here, so the PDF matches exactly what the user saw.
 *
 * The queue worker runs the same image as the web container, so the Blade view
 * and Chromium are both present.
 */
class ExportReportPdf implements ShouldQueue
{
    use Queueable;

    /**
     * Two attempts. A PDF render fails for one of two reasons: a transient
     * Chromium hiccup (worth one retry) or bad data (retrying forever just
     * burns RAM). Two covers the first without indulging the second.
     */
    public int $tries = 2;

    public int $backoff = 10;

    /**
     * Must exceed services.browsershot.timeout (120s) so Browsershot's own
     * timeout fires first and produces a real error, rather than the worker
     * killing the job mid-render and leaving a Chromium orphaned.
     *
     * Keep in step with QUEUE_TIMEOUT in docker-compose.yml.
     */
    public int $timeout = 180;

    /**
     * true for the list reports — the table has more columns than an A4
     * portrait page fits.
     *
     * A plain property with a default, not a promoted readonly one: jobs queued
     * before this field existed unserialise with landscape = false instead of
     * throwing "must not be accessed before initialization" mid-deploy.
     */
    public bool $landscape = false;

    /**
     * @param array<string,mixed> $data Everything the view needs, as plain values.
     *                                  Built in the component, where access rules live.
     */
    public function __construct(
        public readonly string $exportId,
        public readonly int $userId,
        public readonly string $view,
        public readonly array $data,
        public readonly string $filename,
        bool $landscape = false,
    ) {
        $this->landscape = $landscape;
        $this->onQueue(ReportExport::QUEUE);
    }

    public function handle(): void
    {
        // Render Blade here, not in the request: view:cache is warm in this
        // container too, and it keeps the queue payload small.
        $html = view($this->view, $this->data)->render();

        $pdf = $this->landscape
            ? ReportPdf::listFromHtml($html)
            : ReportPdf::fromHtml($html);

        Storage::disk(ReportExport::DISK)->put(ReportExport::path($this->exportId), $pdf);

        ReportExport::ready($this->exportId);

        Log::info('Report PDF generated', [
            'export_id' => $this->exportId,
            'view'      => $this->view,
            'user_id'   => $this->userId,
            'bytes'     => strlen($pdf),
        ]);
    }

    /**
     * Runs after the final attempt. Without this the cache entry stays
     * "queued" forever and the UI spins until the TTL expires — the same
     * silent failure the un-queued version had, just relocated.
     */
    public function failed(?Throwable $e): void
    {
        Log::error('Report PDF failed', [
            'export_id' => $this->exportId,
            'view'      => $this->view,
            'user_id'   => $this->userId,
            'error'     => $e?->getMessage(),
            'class'     => $e ? get_class($e) : null,
        ]);

        // Generic text: this string is rendered to the user, and a Browsershot
        // stack trace can carry filesystem paths and Chromium flags.
        ReportExport::failed(
            $this->exportId,
            'Laporan tidak dapat dijana. Sila cuba lagi atau hubungi pentadbir sistem.',
        );
    }
}
