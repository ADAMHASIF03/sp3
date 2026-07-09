<?php

namespace App\Livewire\Student;

use App\Models\Evaluate;
use App\Models\Teaching_Assigment;
use Livewire\Component;
use Livewire\Attributes\Title;
use App\Models\Subject_Enrollment;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

#[Title('Student | Dashboard')]
class StudentDashboard extends Component
{
    public $studentName;
    public $currentSemester;
    public $enrolledSubjects;
    public $evaluationsCompleted;
    public $pendingEvaluations;
    public $evaluationProgress;

    public function mount()
    {
        $this->studentName = Auth::user()->name ?? 'Student';
        $this->loadDashboardData();
    }

    public function loadDashboardData()
    {
        $student = Student::where('users_id', Auth::user()->id)
            ->with('course')
            ->first();

        if (!$student) {
            $this->resetStats();
            return;
        }

        // Get active semester based on student's programme type 👈 FIXED
        $programmeType         = $student->course->programme_type_id ?? null;
        $this->currentSemester = Semester::where('status', 'Y')
            ->where('programme_type_id', $programmeType)
            ->first();

        if (!$this->currentSemester) {
            $this->resetStats();
            return;
        }

        $semesterId = $this->currentSemester->semester_id;
        $studentId  = $student->student_id;

        // Count enrolled subjects in current semester
        $enrolledSubjectIds = Subject_Enrollment::where('student_id', $studentId)
            ->where('semester_id', $semesterId)
            ->pluck('subject_id');

        $this->enrolledSubjects = $enrolledSubjectIds->count();

        // Count total lecturer assignments for enrolled subjects 👈 FIXED
        // e.g. subject with 2 lecturers = 2 things to evaluate
        $totalToEvaluate = Teaching_Assigment::where('semester_id', $semesterId)
            ->whereIn('subject_id', $enrolledSubjectIds)
            ->count();

        // Count how many lecturer evaluations student has actually submitted 👈 FIXED
        // distinct lecturer+subject combinations
        $this->evaluationsCompleted = Evaluate::where('student_id', $studentId)
            ->where('semester_id', $semesterId)
            ->distinct(['subject_id', 'lecturer_id'])
            ->count('lecturer_id');

        // Pending = total lecturer assignments minus completed
        $this->pendingEvaluations = max(0, $totalToEvaluate - $this->evaluationsCompleted);

        // Progress based on total lecturer assignments not just subjects
        $this->evaluationProgress = $totalToEvaluate > 0
            ? min(100, round(($this->evaluationsCompleted / $totalToEvaluate) * 100, 1))
            : 0;
    }

    private function resetStats()
    {
        $this->enrolledSubjects     = 0;
        $this->evaluationsCompleted = 0;
        $this->pendingEvaluations   = 0;
        $this->evaluationProgress   = 0;
    }

    public function render()
    {
        return view('livewire.student.student-dashboard');
    }
}
