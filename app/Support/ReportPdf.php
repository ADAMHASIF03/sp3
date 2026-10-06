<?php

namespace App\Support;

use Spatie\Browsershot\Browsershot;

/**
 * Centralises Browsershot configuration for evaluation report exports.
 *
 * Six call sites across five components used to build this chain by hand:
 *
 *   portrait  (pdf.lecturer-evaluation-report) one lecturer / course / session:
 *                                       SubjectScore, Admin\ViewReport,
 *                                       Faculty- and DepartmentViewReport,
 *                                       and Admin\ReportList's per-row export
 *   landscape (pdf.faculty-report-list) the tabular list: Admin\ReportList,
 *                                       Faculty- and DepartmentReportList
 *
 * Same duplication problem EvaluationScoring was extracted to solve, plus a
 * container-specific one: Chromium will not launch under Docker's default
 * seccomp profile without --no-sandbox, and the binary is not where
 * Browsershot's auto-detection looks.
 *
 * All settings are env-driven and default to null/false, so behaviour on a
 * Herd/Windows machine with no BROWSERSHOT_* vars set is unchanged.
 */
class ReportPdf
{
    /**
     * A single evaluation report — portrait. (pdf.lecturer-evaluation-report)
     */
    public static function fromHtml(string $html): string
    {
        return self::render($html, landscape: false);
    }

    /**
     * A tabular list export — landscape, because the faculty/department table
     * has more columns than an A4 portrait page fits. (pdf.faculty-report-list)
     */
    public static function listFromHtml(string $html): string
    {
        return self::render($html, landscape: true);
    }

    /**
     * Shared page setup. Orientation is the only thing that varies between the
     * two entry points above.
     */
    protected static function render(string $html, bool $landscape): string
    {
        $shot = self::configure(Browsershot::html($html))
            ->format('A4')
            ->margins(10, 10, 10, 10)
            ->showBackground()
            ->timeout(config('services.browsershot.timeout', 120));

        return ($landscape ? $shot->landscape() : $shot->portrait())->pdf();
    }

    /**
     * Apply environment-specific binary paths and sandbox flags.
     */
    protected static function configure(Browsershot $shot): Browsershot
    {
        if ($chrome = config('services.browsershot.chrome_path')) {
            $shot->setChromePath($chrome);
        }

        if ($node = config('services.browsershot.node_path')) {
            $shot->setNodeBinary($node);
        }

        if (config('services.browsershot.no_sandbox')) {
            $shot->noSandbox();
        }

        return $shot;
    }
}
