<?php

namespace App\Livewire\Concerns;

use Flux\Flux;

/**
 * "Export this report" for the single-report screens: Admin\ViewReport,
 * Lecturer\SubjectScore and Lecturer\FacultyViewReport (and therefore
 * DepartmentViewReport, which extends it).
 *
 * The queueing, polling and download hand-off live in QueuesReportExports,
 * shared with the list screens.
 *
 * The host component must provide:
 *   $overallStats                     — #[Locked]; already exists in all of them
 *   loadData(): void                  — (re)reads every figure from the database;
 *                                       called again just before each export
 *   buildReportData(): array          — already exists in all of them
 *   ensureExportAuthorized(): void    — no-op by default; override where an
 *                                       access rule applies
 *   exportFilename(): string          — optional, default below
 */
trait ExportsReportPdf
{
    use QueuesReportExports;

    /**
     * The view rendered into the PDF. Override if a component needs another.
     *
     * Every screen using this trait prints the same artefact — one lecturer,
     * one course, one session — so they all get the compact layout that fits on
     * a single A4 page. It replaced pdf.evaluation-report, which ran to two
     * pages and has been removed.
     * The list exports are a different artefact and keep pdf.faculty-report-list.
     */
    protected string $exportView = 'pdf.lecturer-evaluation-report';

    /** Hook for components with an access rule. Default: nothing to check. */
    protected function ensureExportAuthorized(): void
    {
        //
    }

    /**
     * Hook for components that may refuse an export for a reason other than
     * access (e.g. results not released yet). Checked after loadData(), so it
     * sees the current state. Return a message to refuse, null to allow.
     */
    protected function exportBlockedReason(): ?string
    {
        return null;
    }

    public function exportToPdf(): void
    {
        $this->ensureExportAuthorized();

        // Never export what the browser sent back. The figures are #[Locked]
        // on every host component, and are re-read from the database here
        // anyway, so the PDF always shows the real, current numbers.
        $this->loadData();

        if ($reason = $this->exportBlockedReason()) {
            Flux::toast(variant: 'danger', text: $reason);

            return;
        }

        if (($this->overallStats['total_students'] ?? 0) === 0) {
            Flux::toast(variant: 'danger', text: 'Cannot export — no students have responded to this evaluation yet.');

            return;
        }

        $this->queueReportExport($this->exportView, $this->buildReportData(), $this->exportFilename());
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
