<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Turns report-list rows into the plain values pdf.faculty-report-list needs,
 * so they can travel to the queue worker.
 *
 * Why not pass the Eloquent rows straight to the job:
 *   - A faculty list is hundreds of Teaching_Assigment models, each with
 *     lecturer, user, course and session loaded. Serialised, that is a large
 *     Redis payload for a PDF that needs six fields per row.
 *   - A model in the worker lazy-loads anything missing, so the PDF could show
 *     different data from the screen the user exported.
 *
 * The objects keep the same shape the view already reads
 * ($row->lecturer?->user?->name, $row->course?->course_code, ...), so the Blade
 * template did not have to change.
 */
final class ReportListPdf
{
    /**
     * @param EloquentCollection<int, \App\Models\Teaching_Assigment> $rows
     *        Rows from a report-list query: avg_score and respondent_count
     *        must already be selected.
     */
    public static function rows(EloquentCollection $rows): Collection
    {
        // One query per relation, not one per row.
        $rows->loadMissing(['lecturer.user', 'lecturer.department', 'course', 'department']);

        return $rows->map(fn ($row) => (object) [
            'lecturer_id'      => $row->lecturer_id,
            'avg_score'        => $row->avg_score,
            'respondent_count' => (int) $row->respondent_count,
            'department'       => self::named($row->department?->name),
            'course'           => $row->course ? (object) [
                'course_code' => $row->course->course_code,
                'course_name' => $row->course->course_name,
            ] : null,
            'lecturer'         => $row->lecturer ? (object) [
                'staff_number' => $row->lecturer->staff_number,
                'user'         => self::named($row->lecturer->user?->name),
                'department'   => self::named($row->lecturer->department?->name),
            ] : null,
        ])->values()->toBase();
    }

    /** A faculty or department as {name, code...} — only what the header prints. */
    public static function faculty(?object $faculty): ?object
    {
        return $faculty ? (object) [
            'faculty_code' => $faculty->faculty_code ?? null,
            'faculty_name' => $faculty->faculty_name ?? null,
        ] : null;
    }

    public static function department(?object $department): ?object
    {
        return $department ? (object) [
            'code' => $department->code ?? null,
            'name' => $department->name ?? null,
        ] : null;
    }

    /** A session row as the header prints it. */
    public static function session(?object $session): ?object
    {
        return $session ? (object) [
            'session_code'  => $session->session_code ?? null,
            'term'          => $session->term ?? null,
            'academic_year' => $session->academic_year ?? null,
        ] : null;
    }

    private static function named(?string $name): ?object
    {
        return $name === null ? null : (object) ['name' => $name];
    }
}
