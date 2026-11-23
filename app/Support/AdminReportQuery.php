<?php

namespace App\Support;

use App\Models\Teaching_Assigment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The one definition of "which reports the admin is looking at".
 *
 * Used by every part of Admin → Reports so they cannot drift apart:
 *   - ReportTable  (the PowerGrid list)
 *   - ReportList   (the summary cards and the faculty PDF export)
 *
 * Same rules as the rest of the app:
 *   - faculty    = the lecturer's faculty (lecturers.faculty_id)
 *   - department = Teaching_Assigment::inDepartment(): the lecturer's current
 *                  department for an active session, the department saved on
 *                  the row for a closed one (same as the HOD report)
 *
 * Every id must already be a validated int: this class never reads input.
 */
final class AdminReportQuery
{
    public static function scope(?int $facultyId = null, ?int $departmentId = null, ?int $sessionId = null): Builder
    {
        return Teaching_Assigment::query()
            ->when($facultyId, fn (Builder $q) => $q->whereHas('lecturer', fn ($l) => $l->where('faculty_id', $facultyId)))
            ->when($departmentId, fn (Builder $q) => $q->inDepartment($departmentId))
            ->when($sessionId, fn (Builder $q) => $q->where('teaching_assignments.academic_sessions_id', $sessionId));
    }

    /** scope() plus lecturer / course / session columns, score and respondents. No orderBy. */
    public static function rows(?int $facultyId = null, ?int $departmentId = null, ?int $sessionId = null): Builder
    {
        return DepartmentReportQuery::withReportColumns(self::scope($facultyId, $departmentId, $sessionId));
    }

    /**
     * The summary cards, in ONE aggregate query over rows(): nothing is
     * hydrated, however many reports the scope holds.
     *
     * Same numbers as DepartmentReportQuery::summary(): the average of every
     * report with at least one respondent, normalised to /60.
     *
     * @return array{average: ?float, band: ?string, courses_total: int, courses_scored: int, courses_unscored: int}
     */
    public static function summary(?int $facultyId = null, ?int $departmentId = null, ?int $sessionId = null): array
    {
        $agg = DB::query()
            ->fromSub(self::rows($facultyId, $departmentId, $sessionId), 'r')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN r.respondent_count > 0 THEN 1 ELSE 0 END) AS scored')
            ->selectRaw('AVG(CASE WHEN r.respondent_count > 0 THEN r.avg_score END) AS avg_raw')
            ->first();

        $total  = (int) ($agg->total ?? 0);
        $scored = (int) ($agg->scored ?? 0);
        $avg    = $agg?->avg_raw !== null ? EvaluationScoring::normalize((float) $agg->avg_raw) : null;

        return [
            'average'          => $avg,
            'band'             => $avg !== null ? EvaluationScoring::performanceBand($avg) : null,
            'courses_total'    => $total,
            'courses_scored'   => $scored,
            'courses_unscored' => $total - $scored,
        ];
    }
}
