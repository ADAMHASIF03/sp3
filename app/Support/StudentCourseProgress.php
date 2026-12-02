<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\Evaluate;
use App\Models\Student;
use App\Models\StudentLecturerAssignment;
use App\Models\Subject_Enrollment;
use Illuminate\Support\Collection;

/**
 * A student's progress, one entry per course — the single source for both
 * Courses to Evaluate (EvaluateList) and the student dashboard, so the two
 * pages can never disagree about what is done (UAT, 1 Dec 2026: the dashboard
 * used to count chosen lecturers and said "all complete" with 6 of 7 courses
 * untouched).
 *
 * Progress is counted per COURSE, so choosing another lecturer never pushes
 * "done" further away. Three queries, whatever the number of courses:
 * enrolments, choices (student_lecturer_assignments, authoritative) and
 * evaluations.
 */
final class StudentCourseProgress
{
    public const CHOOSE  = 'choose';   // student-selection session, nobody chosen yet
    public const TODO    = 'todo';     // at least one chosen lecturer not evaluated
    public const WAITING = 'waiting';  // older session, no lecturer assigned upstream
    public const DONE    = 'done';     // every lecturer on the course evaluated

    /** The student's current session: the active one for their programme type. */
    public static function currentSession(Student $student): ?AcademicSession
    {
        return AcademicSession::where('status', 'Y')
            ->where('programme_type_id', $student->programme->programme_type_id ?? null)
            ->first();
    }

    /**
     * One entry per evaluable course the student is enrolled in this session,
     * in enrolment order (callers sort). Lecturer names are loaded only when
     * asked for: the dashboard needs counts, not names.
     *
     * @return Collection<int, array{course_id: int, session_id: int, code: string, name: string, lecturers: Collection<int, array{lecturer_id: int, name: ?string, evaluated: bool}>, total: int, done: int, state: string}>
     */
    public static function courses(Student $student, AcademicSession $session, bool $withNames = false): Collection
    {
        $sessionId = $session->academic_sessions_id;
        $studentId = $student->student_id;
        $selection = (bool) $session->student_selection;

        // Courses the student is in. Kept as the base so a course still
        // waiting on a lecturer is visible rather than silently absent.
        // TODO: replace the J-prefix reject with a Course::evaluable() scope.
        $enrollments = Subject_Enrollment::with('course')
            ->where('student_id', $studentId)
            ->where('academic_sessions_id', $sessionId)
            ->get()
            ->reject(fn ($e) => str_starts_with(
                strtoupper(trim($e->course->course_code ?? '')), 'J'
            ));

        // Authoritative: one row per evaluation this student owes.
        $pairings = StudentLecturerAssignment::query()
            ->when($withNames, fn ($q) => $q->with('lecturer.user'))
            ->where('student_id', $studentId)
            ->where('academic_sessions_id', $sessionId)
            ->get()
            ->groupBy('course_id');

        // evaluation holds 12 rows per submission, hence the distinct.
        $evaluated = Evaluate::where('student_id', $studentId)
            ->where('academic_sessions_id', $sessionId)
            ->distinct()
            ->get(['course_id', 'lecturer_id'])
            ->map(fn ($e) => "{$e->course_id}-{$e->lecturer_id}")
            ->flip();

        return $enrollments->map(function ($enrollment) use ($pairings, $evaluated, $selection, $withNames, $sessionId) {
            $lecturers = $pairings->get($enrollment->course_id, collect())
                ->map(fn ($p) => [
                    'lecturer_id' => (int) $p->lecturer_id,
                    'name'        => $withNames ? ($p->lecturer->user->name ?? 'Unknown') : null,
                    'evaluated'   => $evaluated->has("{$enrollment->course_id}-{$p->lecturer_id}"),
                ])
                ->sortBy('name')
                ->values();

            $total = $lecturers->count();
            $done  = $lecturers->where('evaluated', true)->count();

            return [
                'course_id'  => (int) $enrollment->course_id,
                'session_id' => (int) ($enrollment->academic_sessions_id ?? $sessionId),
                'code'       => $enrollment->course->course_code ?? 'N/A',
                'name'       => $enrollment->course->course_name ?? 'N/A',
                'lecturers'  => $lecturers,
                'total'      => $total,
                'done'       => $done,
                'state'      => match (true) {
                    $total === 0 && $selection => self::CHOOSE,
                    $total === 0               => self::WAITING,
                    $done < $total             => self::TODO,
                    default                    => self::DONE,
                },
            ];
        })->values();
    }

    /**
     * How many courses are in each state.
     *
     * @param  Collection<int, array{state: string}> $courses  from courses()
     * @return array{choose: int, todo: int, waiting: int, done: int}
     */
    public static function counts(Collection $courses): array
    {
        $byState = $courses->countBy('state');

        return [
            self::CHOOSE  => (int) $byState->get(self::CHOOSE, 0),
            self::TODO    => (int) $byState->get(self::TODO, 0),
            self::WAITING => (int) $byState->get(self::WAITING, 0),
            self::DONE    => (int) $byState->get(self::DONE, 0),
        ];
    }
}
