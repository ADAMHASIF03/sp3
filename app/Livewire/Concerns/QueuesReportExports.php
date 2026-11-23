<?php

namespace App\Livewire\Concerns;

use App\Jobs\ExportReportPdf;
use App\Support\ReportExport;
use Livewire\Attributes\Locked;
use Flux\Flux;

/**
 * Queue a PDF export and follow it until the file is ready.
 *
 * Every component that exports a PDF uses this — the single-report screens
 * through ExportsReportPdf, the list screens (Admin\ReportList,
 * FacultyReportList, DepartmentReportList) directly. That is what keeps
 * CLAUDE.md's rule true everywhere, not just on the screens someone remembered:
 *
 *   "Browsershot NEVER runs in a web request. Always a queued job on the
 *    reports queue."
 *
 * AllExportsAreQueuedTest has an arch() test that fails if any Livewire
 * component calls ReportPdf itself.
 *
 * The Blade side is partials/report-export-status — include it once per page.
 */
trait QueuesReportExports
{
    /*
     * All three are #[Locked]: the server sets them and the browser only reads
     * them. exportStatus in particular is the "already rendering" guard — if the
     * browser could reset it, it could queue unlimited Chromium renders.
     *
     * Ownership is still re-checked from the cache record on every read
     * (ReportExport::findForUser) and again by the download route.
     */
    #[Locked]
    public ?string $exportId = null;

    #[Locked]
    public ?string $exportStatus = null;

    #[Locked]
    public ?string $exportMessage = null;

    /**
     * Queue one render. Returns false when nothing was queued.
     *
     * @param array<string,mixed> $data Plain values only — models and large
     *                                  collections bloat the Redis payload and
     *                                  tempt the worker into lazy-loading.
     */
    protected function queueReportExport(string $view, array $data, string $filename, bool $landscape = false): bool
    {
        // Already rendering: a second click on a slow connection must not queue
        // a second Chromium.
        if ($this->exportStatus === ReportExport::STATUS_QUEUED) {
            return false;
        }

        if (! ReportExport::attempt((int) auth()->id())) {
            Flux::toast(variant: 'danger', text: 'Terlalu banyak permintaan laporan. Sila cuba lagi dalam seminit.');

            return false;
        }

        $this->exportId      = ReportExport::newId();
        $this->exportStatus  = ReportExport::STATUS_QUEUED;
        $this->exportMessage = null;

        ReportExport::queued($this->exportId, (int) auth()->id(), $filename);

        ExportReportPdf::dispatch(
            exportId: $this->exportId,
            userId: (int) auth()->id(),
            view: $view,
            data: $data,
            filename: $filename,
            landscape: $landscape,
        );

        Flux::toast(text: 'Laporan sedang dijana. Muat turun akan bermula sebentar lagi.');

        return true;
    }

    /**
     * Polled from the Blade view while an export is in flight.
     *
     * wire:poll justification (CLAUDE.md asks for one): this is the only way a
     * Livewire component learns that a background job finished. The poll is
     * conditional in the view — it only renders while exportStatus is "queued",
     * so an idle page makes no extra requests.
     */
    public function checkExport(): void
    {
        if ($this->exportStatus !== ReportExport::STATUS_QUEUED || $this->exportId === null) {
            return;
        }

        $record = ReportExport::findForUser($this->exportId, (int) auth()->id());

        if ($record === null) {
            // Expired, or an id that was tampered with. Same outcome either way.
            $this->exportStatus  = ReportExport::STATUS_FAILED;
            $this->exportMessage = 'Pautan muat turun telah tamat tempoh. Sila jana semula.';
            $this->exportId      = null;

            return;
        }

        if ($record['status'] === ReportExport::STATUS_FAILED) {
            $this->exportStatus  = ReportExport::STATUS_FAILED;
            $this->exportMessage = $record['reason'] ?? 'Laporan tidak dapat dijana.';
            $this->exportId      = null;

            return;
        }

        if ($record['status'] === ReportExport::STATUS_READY) {
            $this->exportStatus = ReportExport::STATUS_READY;

            // Browser-side redirect to the download route. The file never passes
            // through Livewire's response, so a 3 MB PDF doesn't ride along in a
            // component update.
            $this->dispatch('report-export-ready', url: route('reports.export.download', $this->exportId));
        }
    }

    public function dismissExport(): void
    {
        $this->exportId      = null;
        $this->exportStatus  = null;
        $this->exportMessage = null;
    }
}
