<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Student lecturer selection — every rule in one place (spec, page 7, as
 * changed on 12 Nov 2026: "pool first, plus a search limited to this
 * session's teaching lecturers").
 *
 *   1  Only the student's own courses in the open session (subject_enrollment).
 *   2  A lecturer from the course's pool (CLiC / admin suggestions), OR any
 *      active lecturer found by the search — the second is saved as source
 *      'search' and stays visible as such. (1 Dec 2026: the search used to be
 *      limited to session_lecturers; CLiC tagging lags, so it now only ORDERS
 *      the results. Entry to `lecturers` is already guarded upstream: only
 *      staff CLiC or the e-Campus file record as teaching ever get a row.)
 *   3  At most max_lecturers_per_course per student per course per session,
 *      checked inside a lock on the student's enrolment row, so two quick
 *      clicks cannot both see "3 chosen" and both add.
 *   4  The same lecturer twice is impossible (unique key uq_slc).
 *   5  A lecturer already evaluated by this student cannot be removed.
 *   6  Only in a student-selection session, only while evaluation is open.
 *   7  Every add and remove is written to student_lecturer_assignment_logs.
 *
 * A pick from the search also makes sure a teaching_assignments row exists
 * (source 'student') so results and reports see it. Such rows are NOT shown
 * to other students as suggestions until the admin accepts them.
 */
final class LecturerSelection
{
    public const OK          = null;
    public const NOT_ALLOWED = 'not_allowed';
    public const CLOSED      = 'closed';
    public const NOT_ENROLLED = 'not_enrolled';
    public const ALREADY     = 'already';
    public const LIMIT       = 'limit';
    public const NOT_CHOSEN  = 'not_chosen';
    public const EVALUATED   = 'evaluated';

    /** The session where this student chooses lecturers now, or null. */
    public static function sessionFor(Student $student): ?AcademicSession
    {
        $session = AcademicSession::currentFor($student->programme?->programme_type_id);

        return $session && $session->student_selection ? $session : null;
    }

    public static function max(): int
    {
        return (int) config('evaluation.max_lecturers_per_course', 4);
    }

    public static function isEnrolled(Student $student, int $courseId, int $sessionId): bool
    {
        return DB::table('subject_enrollment')->where([
            'student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId,
        ])->exists();
    }

    /**
     * The student's choices for one course, with whether each is evaluated.
     *
     * @return Collection<int, object{lecturer_id: int, name: ?string, faculty_code: ?string, faculty_name: ?string, source: ?string, evaluated: bool}>
     */
    public static function chosen(Student $student, int $courseId, int $sessionId): Collection
    {
        $evaluated = DB::table('evaluation')->where([
            'student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId,
        ])->distinct()->pluck('lecturer_id')->flip();

        return DB::table('student_lecturer_assignments as sla')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'sla.lecturer_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.users_id')
            ->leftJoin('faculty as f', 'f.faculty_id', '=', 'l.faculty_id')
            ->where([
                'sla.student_id' => $student->student_id, 'sla.course_id' => $courseId, 'sla.academic_sessions_id' => $sessionId,
            ])
            ->orderBy('u.name')
            ->get(['sla.lecturer_id', 'u.name', 'f.faculty_code', 'f.faculty_name', 'sla.source'])
            ->map(function ($r) use ($evaluated) {
                $r->evaluated = $evaluated->has($r->lecturer_id);

                return $r;
            });
    }

    /**
     * Suggestions for a course: its pool (CLiC, admin or CSV rows — never
     * rows created by another student's search pick), minus already chosen.
     *
     * @param  list<int> $exclude
     * @return Collection<int, object{lecturer_id: int, name: ?string, faculty_code: ?string, faculty_name: ?string}>
     */
    public static function pool(int $courseId, int $sessionId, array $exclude = []): Collection
    {
        return DB::table('teaching_assignments as ta')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'ta.lecturer_id')
            ->join('users as u', 'u.id', '=', 'l.users_id')
            ->leftJoin('faculty as f', 'f.faculty_id', '=', 'l.faculty_id')
            ->where('ta.course_id', $courseId)
            ->where('ta.academic_sessions_id', $sessionId)
            ->where(fn ($q) => $q->whereNull('ta.source')->orWhere('ta.source', '<>', 'student'))
            ->where('u.role', 'Lecturer')
            ->whereNull('u.deactivated_at')
            ->whereNotIn('l.lecturer_id', $exclude)
            ->orderBy('u.name')
            ->get(['l.lecturer_id', 'u.name', 'f.faculty_code', 'f.faculty_name']);
    }

    /** Most results for a name search, and for listing a whole faculty. */
    public const SEARCH_LIMIT = 20;
    public const BROWSE_LIMIT = 50;

    /** How many results search() returns at most, for the page's "showing the first N". */
    public static function limitFor(?int $facultyId): int
    {
        return $facultyId !== null ? self::BROWSE_LIMIT : self::SEARCH_LIMIT;
    }

    /**
     * "My lecturer isn't listed": every active lecturer, by name or staff
     * number (at least 3 characters), and/or by faculty. Lecturers recorded as
     * teaching in this session (session_lecturers) come first, then the rest,
     * each group by name. At most limitFor($facultyId) rows. Name matching
     * follows the DB collation, which is case-insensitive, so "aminah" finds
     * "AMINAH".
     *
     * $facultyId must already be checked against faculties() by the caller.
     *
     * @param  list<int> $exclude
     * @return Collection<int, object{lecturer_id: int, name: ?string, faculty_code: ?string, faculty_name: ?string}>
     */
    public static function search(string $sessionCode, string $term, array $exclude = [], ?int $facultyId = null): Collection
    {
        $term   = trim($term);
        $byName = mb_strlen($term) >= 3;

        if (! $byName && $facultyId === null) {
            return collect();
        }

        // session_lecturers is unique on (session_code, lecturer_id): the join adds at most one row.
        $query = DB::table('lecturers as l')
            ->join('users as u', 'u.id', '=', 'l.users_id')
            ->leftJoin('faculty as f', 'f.faculty_id', '=', 'l.faculty_id')
            ->leftJoin('session_lecturers as sl', function ($join) use ($sessionCode) {
                $join->on('sl.lecturer_id', '=', 'l.lecturer_id')->where('sl.session_code', '=', $sessionCode);
            })
            ->where('u.role', 'Lecturer')
            ->whereNull('u.deactivated_at')
            ->whereNotIn('l.lecturer_id', $exclude);

        if ($byName) {
            // The term is a LIKE pattern: escape its wildcards.
            $like  = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            $staff = StaffNumber::normalize($term);

            $query->where(fn ($q) => $q->where('u.name', 'like', $like)->orWhere('l.staff_number', $staff));
        }

        if ($facultyId !== null) {
            $query->where('l.faculty_id', $facultyId);
        }

        return $query
            ->orderByRaw('CASE WHEN sl.lecturer_id IS NULL THEN 1 ELSE 0 END')   // teaching here first
            ->orderBy('u.name')
            ->limit(self::limitFor($facultyId))
            ->get(['l.lecturer_id', 'u.name', 'f.faculty_code', 'f.faculty_name']);
    }

    /**
     * Faculties a student can filter the search by: those with at least one
     * active lecturer — the same people search() can find. Uses each
     * lecturer's own faculty (lecturers.faculty_id), so nobody is listed
     * under two faculties.
     *
     * @return Collection<int, object{faculty_id: int, faculty_code: ?string, faculty_name: ?string}>
     */
    public static function faculties(): Collection
    {
        return DB::table('lecturers as l')
            ->join('users as u', 'u.id', '=', 'l.users_id')
            ->join('faculty as f', 'f.faculty_id', '=', 'l.faculty_id')
            ->where('u.role', 'Lecturer')
            ->whereNull('u.deactivated_at')
            ->distinct()
            ->orderBy('f.faculty_name')
            ->get(['f.faculty_id', 'f.faculty_code', 'f.faculty_name']);
    }

    /** Add one lecturer. Returns null on success, else one of the constants. */
    public static function add(Student $student, AcademicSession $session, int $courseId, int $lecturerId, int $actorUserId): ?string
    {
        if (! $session->student_selection || ! $session->isEvaluationOpen()) {
            return self::CLOSED;
        }

        $sessionId = (int) $session->academic_sessions_id;

        return DB::transaction(function () use ($student, $session, $sessionId, $courseId, $lecturerId, $actorUserId) {
            $key = ['student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId];

            // Rule 3: the lock. Every add / remove for this student + course
            // waits here, so the count below cannot go stale.
            $enrolment = DB::table('subject_enrollment')->where($key)->lockForUpdate()->first();

            if ($enrolment === null) {
                return self::NOT_ENROLLED;
            }

            $current = DB::table('student_lecturer_assignments')->where($key)->pluck('lecturer_id')->map(fn ($id) => (int) $id);

            if ($current->contains($lecturerId)) {
                return self::ALREADY;
            }

            if ($current->count() >= self::max()) {
                return self::LIMIT;
            }

            $source = self::sourceFor($session, $courseId, $lecturerId);

            if ($source === null) {
                return self::NOT_ALLOWED;
            }

            DB::table('student_lecturer_assignments')->insert($key + [
                'lecturer_id' => $lecturerId,
                'chosen_at'   => now(),
                'source'      => $source,
            ]);

            if ($source === 'search') {
                DB::table('teaching_assignments')->insertOrIgnore([
                    'lecturer_id'          => $lecturerId,
                    'course_id'            => $courseId,
                    'academic_sessions_id' => $sessionId,
                    'assigned_at'          => now(),
                    'source'               => 'student',
                ]);
            }

            self::log($key, $lecturerId, 'add', $actorUserId, $source === 'search' ? 'student: search' : 'student: pool');

            return self::OK;
        });
    }

    /** Remove one lecturer. Returns null on success, else one of the constants. */
    public static function remove(Student $student, AcademicSession $session, int $courseId, int $lecturerId, int $actorUserId): ?string
    {
        if (! $session->student_selection || ! $session->isEvaluationOpen()) {
            return self::CLOSED;
        }

        $sessionId = (int) $session->academic_sessions_id;

        return DB::transaction(function () use ($student, $sessionId, $courseId, $lecturerId, $actorUserId) {
            $key = ['student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId];

            if (DB::table('subject_enrollment')->where($key)->lockForUpdate()->first() === null) {
                return self::NOT_ENROLLED;
            }

            $choice = $key + ['lecturer_id' => $lecturerId];

            if (! DB::table('student_lecturer_assignments')->where($choice)->exists()) {
                return self::NOT_CHOSEN;
            }

            // Rule 5: an evaluation is never undone by removing the lecturer.
            if (DB::table('evaluation')->where($choice)->exists()) {
                return self::EVALUATED;
            }

            DB::table('student_lecturer_assignments')->where($choice)->delete();
            self::log($key, $lecturerId, 'remove', $actorUserId, 'student');

            // A pool row that only existed because of a search pick goes when
            // nobody has that lecturer for that course any more.
            $poolKey = ['lecturer_id' => $lecturerId, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId];

            if (! DB::table('student_lecturer_assignments')->where($poolKey)->exists()) {
                DB::table('teaching_assignments')->where($poolKey)->where('source', 'student')->delete();
            }

            return self::OK;
        });
    }

    /**
     * 'pool', 'search', or null when this lecturer may not be picked: only an
     * active account with role Lecturer — the same people search() finds.
     */
    private static function sourceFor(AcademicSession $session, int $courseId, int $lecturerId): ?string
    {
        $active = DB::table('lecturers as l')
            ->join('users as u', 'u.id', '=', 'l.users_id')
            ->where('l.lecturer_id', $lecturerId)
            ->where('u.role', 'Lecturer')
            ->whereNull('u.deactivated_at')
            ->exists();

        if (! $active) {
            return null;
        }

        $inPool = DB::table('teaching_assignments')
            ->where(['lecturer_id' => $lecturerId, 'course_id' => $courseId, 'academic_sessions_id' => $session->academic_sessions_id])
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '<>', 'student'))
            ->exists();

        return $inPool ? 'pool' : 'search';
    }

    /** @param array{student_id: int, course_id: int, academic_sessions_id: int} $key */
    private static function log(array $key, int $lecturerId, string $action, int $actorUserId, string $reason): void
    {
        DB::table('student_lecturer_assignment_logs')->insert($key + [
            'lecturer_id' => $lecturerId,
            'action'      => $action,
            'users_id'    => $actorUserId,
            'reason'      => $reason,
            'created_at'  => now(),
        ]);
    }
}
