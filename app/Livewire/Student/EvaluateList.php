<?php

namespace App\Livewire\Student;

use App\Models\Student;
use App\Support\LecturerSelection;
use App\Support\StudentCourseProgress;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Student → Courses to evaluate.
 *
 * One card per course, with the lecturers the student owes an evaluation
 * nested inside. Progress is counted per COURSE (StudentCourseProgress, shared
 * with the student dashboard). Courses that still need something from the
 * student are listed first.
 */
#[Title('Student | Courses to evaluate')]
class EvaluateList extends Component
{
    /** Course states, in the order they are listed. */
    public const CHOOSE  = StudentCourseProgress::CHOOSE;
    public const TODO    = StudentCourseProgress::TODO;
    public const WAITING = StudentCourseProgress::WAITING;
    public const DONE    = StudentCourseProgress::DONE;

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

        $session = StudentCourseProgress::currentSession($student);

        if (! $session) {
            return $empty;
        }

        $selection = (bool) $session->student_selection;
        $open      = $session->isEvaluationOpen();
        $max       = LecturerSelection::max();

        $courses = StudentCourseProgress::courses($student, $session, withNames: true)
            ->map(fn (array $c) => $c + [
                // The choose page is also where a lecturer is removed, so keep
                // the way back open while there is room OR something to undo.
                'can_change' => $selection && $open && $c['total'] > 0 && ($c['total'] < $max || $c['done'] < $c['total']),
            ])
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
