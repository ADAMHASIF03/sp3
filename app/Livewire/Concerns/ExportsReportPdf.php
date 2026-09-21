<?php

namespace App\Livewire\Concerns;

use App\Jobs\ExportReportPdf;
use App\Support\ReportExport;
use Livewire\Attributes\Locked;
use Masmerise\Toaster\Toaster;

/**
 * The "export this report" interaction, shared by Admin\Report\ViewReport and
 * Lecturer\FacultyViewReport (and therefore DepartmentViewReport, which extends it).
 *
 * The three components had the same 25-line exportToPdf() copy-pasted, which is
 * how the un-queued Browsershot call ended up in three places at once.
 *
 * The host component must provide:
 *   buildReportData(): array          — already exists in all three
 *   exportFilename(): string          — see the note below
 *   ensureExportAuthorized(): void    — no-op by default; override where an
 *                                       access rule applies
 */
trait ExportsReportPdf
{
    /**
     * Both are short scalars, so they are safe as public properties — unlike a
     * report payload, which CLAUDE.md rules out because Livewire serialises
     * public properties to the client on every request.
     *
     * exportId is #[Locked] — the server sets it, the client never needs to,
     * and Livewire will reject a tampered value outright. Defence in depth
     * only: every read still goes through ReportExport::findForUser(), which
     * matches the stored user_id, and the download route repeats that check.
     */
    #[Locked]
    public ?string $exportId = null;

    public ?string $exportStatus = null;

    public ?string $exportMessage = null;

    /** The view rendered into the PDF. Override if a component needs another. */
    protected string $exportView = 'pdf.evaluation-report';

    /** Hook for components with an access rule. Default: nothing to check. */
    protected function ensureExportAuthorized(): void
    {
        //
    }

    public function exportToPdf(): void
    {
        $this->ensureExportAuthorized();

        if (($this->overallStats['total_students'] ?? 0) === 0) {
            Toaster::error('Cannot export — no students have responded to this evaluation yet.');

            return;
        }

        // An export already in flight: don't queue a second Chromium for the
        // same click. Double-submit is easy on a slow connection.
        if ($this->exportStatus === ReportExport::STATUS_QUEUED) {
            return;
        }

        $this->exportId      = ReportExport::newId();
        $this->exportStatus  = ReportExport::STATUS_QUEUED;
        $this->exportMessage = null;

        $filename = $this->exportFilename();

        ReportExport::queued($this->exportId, auth()->id(), $filename);

        ExportReportPdf::dispatch(
            exportId: $this->exportId,
            userId: auth()->id(),
            view: $this->exportView,
            data: $this->buildReportData(),
            filename: $filename,
        );

        Toaster::info('Laporan sedang dijana. Muat turun akan bermula sebentar lagi.');
    }

    /**
     * Polled from the Blade view while an export is in flight.
     *
     * wire:poll justification (CLAUDE.md asks for one): this is the only way a
     * Livewire component learns that a background job finished. The poll is
     * conditional in the view — it only renders while exportStatus is "queued",
     * so an idle report page makes no extra requests.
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

    /**
     * Default filename. Components with different context can override.
     */
    protected function exportFilename(): string
    {
        return 'LaporanSoalSelidik_'
            . str($this->subjectInfo->course_code ?? 'kursus')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';
    }
}
