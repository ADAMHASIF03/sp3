<?php

namespace App\Livewire\Student;

use App\Models\AcademicSession;
use App\Models\Evaluate;
use App\Models\Student;
use App\Models\StudentLecturerAssignment;
use App\Models\Subject_Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Student | Courses to evaluate')]
class EvaluateList extends Component
{
    #[Computed]
    public function data(): array
    {
        $empty = [
            'rows' => collect(),
            'currentAcademicSession' => null,
            'evaluationOpen' => false,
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

        $rows = collect();

        foreach ($enrollments as $enrollment) {
            $coursePairings = $pairings->get($enrollment->course_id, collect());

            if ($coursePairings->isEmpty()) {
                $rows->push([
                    'enrollment'    => $enrollment,
                    'assignment'    => null,
                    'lecturer_id'   => null,
                    'lecturer_name' => null,
                    'has_evaluated' => false,
                ]);
                continue;
            }

            foreach ($coursePairings as $pairing) {
                $rows->push([
                    'enrollment'    => $enrollment,
                    'assignment'    => $pairing,
                    'lecturer_id'   => $pairing->lecturer_id,
                    'lecturer_name' => $pairing->lecturer->user->name ?? 'Unknown',
                    'has_evaluated' => $evaluated->has("{$enrollment->course_id}-{$pairing->lecturer_id}"),
                ]);
            }
        }

       return ['rows' => $rows,'currentAcademicSession' => $session,'evaluationOpen' => $session->isEvaluationOpen(),];
    }

    public function render()
    {
        return view('livewire.student.evaluatelist', $this->data());
    }
}
