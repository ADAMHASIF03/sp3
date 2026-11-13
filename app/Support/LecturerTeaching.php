<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * "Does this lecturer teach this course in this session?" — one answer for
 * every lecturer-facing page, so the course list and the results page can
 * never disagree.
 *
 *   Old sessions (student_selection = 0): a teaching_assignments row, as
 *   always. Nothing anyone has already seen changes.
 *
 *   Student-selection sessions (262 onwards): a student must have chosen the
 *   lecturer (student_lecturer_assignments). Being in the CLiC pool is only a
 *   suggestion for students — e-Campus tagging is unreliable when 2–4
 *   lecturers share a class — so until a student picks them, the lecturer
 *   does not see the course.
 */
final class LecturerTeaching
{
    public static function teaches(int $lecturerId, int $courseId, int $sessionId): bool
    {
        $selection = (bool) DB::table('academic_sessions')
            ->where('academic_sessions_id', $sessionId)
            ->value('student_selection');

        return DB::table($selection ? 'student_lecturer_assignments' : 'teaching_assignments')
            ->where('lecturer_id', $lecturerId)
            ->where('course_id', $courseId)
            ->where('academic_sessions_id', $sessionId)
            ->exists();
    }

    /**
     * Limits a query over teaching_assignments to the rows that count under
     * the rule above. $ta is the table name or alias used in the query.
     */
    public static function constrain(Builder $query, string $ta = 'teaching_assignments'): void
    {
        $query->where(function (Builder $q) use ($ta) {
            $q->whereNotExists(fn (Builder $s) => $s->selectRaw('1')
                ->from('academic_sessions as sel_s')
                ->whereColumn('sel_s.academic_sessions_id', "{$ta}.academic_sessions_id")
                ->where('sel_s.student_selection', true))
              ->orWhereExists(fn (Builder $s) => $s->selectRaw('1')
                ->from('student_lecturer_assignments as sel_a')
                ->whereColumn('sel_a.lecturer_id', "{$ta}.lecturer_id")
                ->whereColumn('sel_a.course_id', "{$ta}.course_id")
                ->whereColumn('sel_a.academic_sessions_id', "{$ta}.academic_sessions_id"));
        });
    }
}
