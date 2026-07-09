<?php

namespace App\Livewire\Student;

use App\Models\Evaluate;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\Auth;
use App\Models\Subject_Enrollment;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
#[Title('Student | SubjectList')]

class EvaluateList extends Component
{
    use WithPagination;
    public $statusFilter = '';

    public function render()
    {
        $student = Student::where('users_id', Auth::user()->id)->first();

        // Get student's programme type to find correct active semester
        $programmeType   = $student->course->programme_type_id ?? null;
        $currentSemester = Semester::where('status', 'Y')
            ->where('programme_type_id', $programmeType)
            ->first();

        if (!$currentSemester || !$student) {
            return view('livewire.student.evaluatelist', [
                'rows'            => collect(),
                'currentSemester' => null
            ]);
        }

        // Get all enrolled subjects for current semester
        $enrollments = Subject_Enrollment::with(['subject', 'semester'])
            ->where('student_id', $student->student_id)
            ->where('semester_id', $currentSemester->semester_id)
            ->get();

        // For each enrollment, get ALL lecturers assigned to that subject
        // This means one subject with 2 lecturers = 2 rows in the table
        $rows = collect();

        foreach ($enrollments as $enrollment) {
            $assignments = Teaching_Assigment::with(['lecturer.user', 'subject', 'semester'])
                ->where('subject_id', $enrollment->subject_id)
                ->where('semester_id', $currentSemester->semester_id)
                ->get();

            if ($assignments->isEmpty()) {
                // No lecturer assigned - still show the row so student knows
                $rows->push([
                    'enrollment'    => $enrollment,
                    'assignment'    => null,
                    'lecturer_id'   => null,
                    'lecturer_name' => null,
                    'has_evaluated' => false,
                ]);
            } else {
                foreach ($assignments as $assignment) {
                    // Check if student already evaluated THIS specific lecturer for this subject
                    $hasEvaluated = Evaluate::where('student_id', $student->student_id)
                        ->where('subject_id', $enrollment->subject_id)
                        ->where('semester_id', $currentSemester->semester_id)
                        ->where('lecturer_id', $assignment->lecturer_id)
                        ->exists();

                    $rows->push([
                        'enrollment'    => $enrollment,
                        'assignment'    => $assignment,
                        'lecturer_id'   => $assignment->lecturer_id,
                        'lecturer_name' => $assignment->lecturer->user->name ?? 'Unknown',
                        'has_evaluated' => $hasEvaluated,
                    ]);
                }
            }
        }

        return view('livewire.student.evaluatelist', [
            'rows'            => $rows,
            'currentSemester' => $currentSemester
        ]);
    }
}
