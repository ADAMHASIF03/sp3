<?php

namespace App\Livewire\Student;

use App\Models\AcademicSession;
use App\Models\Evaluate;
use App\Models\Student;
use App\Models\StudentLecturerAssignment;
use App\Models\Subject_Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Student | Dashboard')]
class StudentDashboard extends Component
{
    public $studentName;
    public $currentAcademicSession;
    public $enrolledSubjects;
    public $totalToEvaluate;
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
        $student = Student::where('users_id', Auth::id())
            ->with('programme')
            ->first();

        if (! $student) {
            $this->resetStats();
            return;
        }

        $this->currentAcademicSession = AcademicSession::where('status', 'Y')
            ->where('programme_type_id', $student->programme->programme_type_id ?? null)
            ->first();

        if (! $this->currentAcademicSession) {
            $this->resetStats();
            return;
        }

        $semesterId = $this->currentAcademicSession->academic_sessions_id;
        $studentId  = $student->student_id;

        // Courses the student is enrolled in this session, excluding J-prefixed
        // codes. TODO: replace with a Course::evaluable() scope — the same rule
        // is duplicated in EvaluateList.
        $enrolledCourseIds = Subject_Enrollment::with('course')
            ->where('student_id', $studentId)
            ->where('academic_sessions_id', $semesterId)
            ->get()
            ->reject(fn ($e) => str_starts_with(
                strtoupper(trim($e->course->course_code ?? '')), 'J'
            ))
            ->pluck('course_id');

        $this->enrolledSubjects = $enrolledCourseIds->count();

        // One evaluation is owed per pairing. student_lecturer_assignments is
        // authoritative: a lecturer can be assigned to a course without
        // teaching every student in it.
        $this->totalToEvaluate = StudentLecturerAssignment::where('student_id', $studentId)
            ->where('academic_sessions_id', $semesterId)
            ->whereIn('course_id', $enrolledCourseIds)
            ->count();

        // Distinct (course, lecturer) pairs already submitted.
        // evaluation holds 12 rows per submission, hence the distinct.
        $this->evaluationsCompleted = Evaluate::where('student_id', $studentId)
            ->where('academic_sessions_id', $semesterId)
            ->whereIn('course_id', $enrolledCourseIds)
            ->distinct(['course_id', 'lecturer_id'])
            ->count('lecturer_id');

        $this->pendingEvaluations = max(0, $this->totalToEvaluate - $this->evaluationsCompleted);

        $this->evaluationProgress = $this->totalToEvaluate > 0
            ? min(100, round(($this->evaluationsCompleted / $this->totalToEvaluate) * 100, 1))
            : 0;
    }

    private function resetStats()
    {
        $this->enrolledSubjects     = 0;
        $this->totalToEvaluate      = 0;
        $this->evaluationsCompleted = 0;
        $this->pendingEvaluations   = 0;
        $this->evaluationProgress   = 0;
    }

    public function render()
    {
        return view('livewire.student.student-dashboard');
    }
}
