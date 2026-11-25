<?php

namespace App\Support;

use App\Models\Department;
use App\Models\Evaluate;
use App\Models\Teaching_Assigment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one definition of "what a Head of Department (KJ) may see".
 *
 * Used by every part of the KJ department report so they cannot drift apart:
 *   - DepartmentReportTable  (the PowerGrid list and its filter options)
 *   - DepartmentReportList   (the department average cards and the PDF export)
 *   - LecturerDashboard      (the "department average" benchmark card), so a
 *                            lecturer and their KJ always see the same number
 *
 * DepartmentViewReport keeps its own exists() check, but on the same
 * Teaching_Assigment::inDepartment() and resultsReleased() rules, so a KJ can
 * never open a report their list would not show them.
 *
 * Sessions whose results the admin has not released are left out entirely.
 *
 * The department always comes from the logged-in user (headedDepartment), and
 * the session id must already be a validated int — this class trusts neither
 * from the browser because it never receives them from the browser.
 */
final class DepartmentReportQuery
{
    /**
     * Teaching assignments in the department (active session → lecturer's
     * current department; closed session → department saved on the row),
     * optionally narrowed to one session.
     */
    public static function scope(Department $department, ?int $sessionId = null): Builder
    {
        return Teaching_Assigment::query()
            ->inDepartment($department->department_id)
            // Only sessions whose results the admin has released. The KJ
            // teaches too, so they wait like every other lecturer.
            ->resultsReleased()
            ->when($sessionId, fn (Builder $q) => $q->where('teaching_assignments.academic_sessions_id', $sessionId));
    }

    /**
     * scope() plus everything a report row shows: lecturer, course and session
     * columns (joined, so they can be searched and sorted) and the two
     * evaluation aggregates as correlated subqueries.
     *
     * No orderBy here — callers add their own (PowerGrid adds the user's sort).
     */
    public static function rows(Department $department, ?int $sessionId = null): Builder
    {
        return self::withReportColumns(self::scope($department, $sessionId));
    }

    /**
     * Adds the report-row columns to any teaching-assignment scope. Shared
     * with AdminReportQuery, so the admin list and the HOD list compute the
     * score and respondents the same way.
     */
    public static function withReportColumns(Builder $scope): Builder
    {
        $sameReport = fn ($q) => $q
            ->whereColumn('evaluation.lecturer_id', 'teaching_assignments.lecturer_id')
            ->whereColumn('evaluation.course_id', 'teaching_assignments.course_id')
            ->whereColumn('evaluation.academic_sessions_id', 'teaching_assignments.academic_sessions_id');

        return $scope
            ->leftJoin('lecturers', 'lecturers.lecturer_id', '=', 'teaching_assignments.lecturer_id')
            ->leftJoin('users', 'users.id', '=', 'lecturers.users_id')
            ->leftJoin('courses', 'courses.course_id', '=', 'teaching_assignments.course_id')
            ->leftJoin('academic_sessions', 'academic_sessions.academic_sessions_id', '=', 'teaching_assignments.academic_sessions_id')
            ->select(
                'teaching_assignments.*',
                'users.name as lecturer_name',
                'lecturers.staff_number',
                'courses.course_code',
                'courses.course_name',
                'academic_sessions.term',
                'academic_sessions.academic_year',
            )
            // addSelect AFTER select() — select() resets the column list.
            ->addSelect(['avg_score' => Evaluate::selectRaw('AVG(score)')->tap($sameReport)])
            ->addSelect(['respondent_count' => Evaluate::selectRaw('COUNT(DISTINCT student_id)')->tap($sameReport)]);
    }

    /**
     * Department summary from rows() results: the average of every course
     * that has at least one respondent, normalised to /60.
     *
     * @param  Collection<int, mixed>  $rows
     * @return array{average: ?float, band: ?string, courses_total: int, courses_scored: int, courses_unscored: int, lecturers_scored: int}
     */
    public static function summary(Collection $rows): array
    {
        $scored = $rows->filter(fn ($r) => (int) $r->respondent_count > 0);
        $avg    = $scored->isEmpty() ? null
            : EvaluationScoring::normalize((float) $scored->avg('avg_score'));

        return [
            'average'          => $avg,
            'band'             => $avg !== null ? EvaluationScoring::performanceBand($avg) : null,
            'courses_total'    => $rows->count(),
            'courses_scored'   => $scored->count(),
            'courses_unscored' => $rows->count() - $scored->count(),
            // How many different lecturers the average is built from. The
            // lecturer dashboard hides the benchmark when this is small, so a
            // department average cannot reveal one colleague's score.
            'lecturers_scored' => $scored->pluck('lecturer_id')->unique()->count(),
        ];
    }

    /** A WHERE EXISTS body: "this teaching assignment has at least one evaluation". */
    public static function hasEvaluations(): \Closure
    {
        return fn ($q) => $q->selectRaw('1')
            ->from('evaluation')
            ->whereColumn('evaluation.lecturer_id', 'teaching_assignments.lecturer_id')
            ->whereColumn('evaluation.course_id', 'teaching_assignments.course_id')
            ->whereColumn('evaluation.academic_sessions_id', 'teaching_assignments.academic_sessions_id');
    }
}
