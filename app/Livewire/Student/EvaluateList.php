<?php

namespace App\Livewire\Student;

use App\Models\AcademicSession;
use App\Models\Evaluate;
use App\Models\Student;
use App\Models\StudentLecturerAssignment;
use App\Models\Subject_Enrollment;
use App\Support\LecturerSelection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Student → Courses to evaluate.
 *
 * One card per course, with the lecturers the student owes an evaluation
 * nested inside. Progress is counted per COURSE, so choosing another lecturer
 * never pushes "done" further away. Courses that still need something from
 * the student are listed first.
 */
#[Title('Student | Courses to evaluate')]
class EvaluateList extends Component
{
    /** Course states, in the order they are listed. */
    public const CHOOSE  = 'choose';   // student-selection session, nobody chosen yet
    public const TODO    = 'todo';     // at least one chosen lecturer not evaluated
    public const WAITING = 'waiting';  // older session, no lecturer assigned upstream
    public const DONE    = 'done';     // every lecturer on the course evaluated

    private const ORDER = [self::CHOOSE => 0, self::TODO => 1, self::WAITING => 2, self::DONE => 3];

    #[Computed]
    public function data(): array
    {
        $empty = [
            'courses'                => collect(),
            'doneCount'              => 0,
            'currentAcademicSession' => null,
            'evaluationOpen'         => false,
            'selection'              => false,
        ];

        $student = Student::with('programme')
            ->where('users_id', Auth::id())
            ->first();

        if (! $student) {
            return $empty;
        }

        $session = AcademicSession::where('status', 'Y')
            ->where('programme_type_id', $student->programme->programme_type_id ?? null)
            ->first();

        if (! $session) {
            return $empty;
        }

        $sessionId = $session->academic_sessions_id;
        $studentId = $student->student_id;
        $selection = (bool) $session->student_selection;
        $open      = $session->isEvaluationOpen();
        $max       = LecturerSelection::max();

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
        $pairings = StudentLecturerAssignment::with('lecturer.user')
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

        $courses = $enrollments->map(function ($enrollment) use ($pairings, $evaluated, $selection, $open, $max, $sessionId) {
            $lecturers = $pairings->get($enrollment->course_id, collect())
                ->map(fn ($p) => [
                    'lecturer_id' => (int) $p->lecturer_id,
                    'name'        => $p->lecturer->user->name ?? 'Unknown',
                    'evaluated'   => $evaluated->has("{$enrollment->course_id}-{$p->lecturer_id}"),
                ])
                ->sortBy('name')
                ->values();

            $total = $lecturers->count();
            $done  = $lecturers->where('evaluated', true)->count();

            $state = match (true) {
                $total === 0 && $selection => self::CHOOSE,
                $total === 0               => self::WAITING,
                $done < $total             => self::TODO,
                default                    => self::DONE,
            };

            return [
                'course_id'   => (int) $enrollment->course_id,
                'session_id'  => (int) ($enrollment->academic_sessions_id ?? $sessionId),
                'code'        => $enrollment->course->course_code ?? 'N/A',
                'name'        => $enrollment->course->course_name ?? 'N/A',
                'lecturers'   => $lecturers,
                'total'       => $total,
                'done'        => $done,
                'state'       => $state,
                // The choose page is also where a lecturer is removed, so keep
                // the way back open while there is room OR something to undo.
                'can_change'  => $selection && $open && $total > 0 && ($total < $max || $done < $total),
            ];
        })
            ->sortBy(fn ($c) => sprintf('%d-%s', self::ORDER[$c['state']], $c['code']))
            ->values();

        return [
            'courses'                => $courses,
            'doneCount'              => $courses->where('state', self::DONE)->count(),
            'currentAcademicSession' => $session,
            'evaluationOpen'         => $open,
            // From 262 on: the student chooses the lecturers (ChooseLecturers).
            'selection'              => $selection,
        ];
    }

    public function render()
    {
        return view('livewire.student.evaluatelist', $this->data());
    }
}
