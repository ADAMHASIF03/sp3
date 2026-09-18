<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Shared rules for lecturer ↔ department tagging, used by the admin dashboard,
 * lecturer list and academic session page so they all count the same way.
 */
class DepartmentTagging
{
    /**
     * Number of distinct lecturers with no department who teach in the given sessions.
     *
     * @param  iterable<int>  $sessionIds
     */
    public static function untaggedTeachingCount(iterable $sessionIds): int
    {
        $ids = collect($sessionIds)->filter()->values();

        if ($ids->isEmpty()) {
            return 0;
        }

        return (int) DB::table('teaching_assignments as ta')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'ta.lecturer_id')
            ->whereIn('ta.academic_sessions_id', $ids)
            ->whereNull('l.department_id')
            ->distinct()
            ->count('l.lecturer_id');
    }

    /**
     * Untagged teaching lecturers, counted per session in one query.
     *
     * @param  iterable<int>  $sessionIds
     * @return Collection<int, int>  academic_sessions_id => count
     */
    public static function untaggedTeachingCountBySession(iterable $sessionIds): Collection
    {
        $ids = collect($sessionIds)->filter()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('teaching_assignments as ta')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'ta.lecturer_id')
            ->whereIn('ta.academic_sessions_id', $ids)
            ->whereNull('l.department_id')
            ->groupBy('ta.academic_sessions_id')
            // Alias both columns: pluck() reads them back by property name, so a
            // raw expression or a table-prefixed name ('ta.x') cannot be plucked.
            ->selectRaw('ta.academic_sessions_id as session_id, COUNT(DISTINCT l.lecturer_id) as untagged')
            ->pluck('untagged', 'session_id')
            ->map(fn ($n) => (int) $n);
    }

    /**
     * Save each lecturer's CURRENT department onto their teaching_assignments rows
     * for the given sessions. Called when those sessions are replaced (closed).
     *
     * Overwrites any earlier saved value, so re-closing a session re-saves it.
     * Lecturers with no department are saved as NULL (they appear in no HOD report).
     *
     * @param  iterable<int>  $sessionIds
     * @return int  rows updated
     */
    public static function snapshotSessions(iterable $sessionIds): int
    {
        $ids = collect($sessionIds)->filter()->values();

        if ($ids->isEmpty()) {
            return 0;
        }

        return DB::table('teaching_assignments')
            ->join('lecturers', 'lecturers.lecturer_id', '=', 'teaching_assignments.lecturer_id')
            ->whereIn('teaching_assignments.academic_sessions_id', $ids)
            ->update(['teaching_assignments.department_id' => DB::raw('lecturers.department_id')]);
    }
}
