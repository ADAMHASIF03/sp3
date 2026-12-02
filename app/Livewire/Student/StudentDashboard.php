<?php

namespace App\Livewire\Student;

use App\Models\Student;
use App\Support\StudentCourseProgress;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Student dashboard: progress counted per COURSE, with the same states as
 * Courses to Evaluate (StudentCourseProgress), so the two pages always agree.
 *
 * Until 1 Dec 2026 it counted chosen lecturers, so a student who had chosen
 * and evaluated one lecturer in one of seven courses saw "All evaluations
 * complete" at 100%.
 */
#[Title('Student | Dashboard')]
class StudentDashboard extends Component
{
    public $studentName;
    public $currentAcademicSession;

    public int $enrolledSubjects = 0;
    public int $coursesDone = 0;
    public int $coursesToChoose = 0;     // nobody chosen yet (student-selection session)
    public int $coursesToEvaluate = 0;   // a chosen lecturer still to evaluate
    public int $coursesWaiting = 0;      // older session, no lecturer assigned upstream
    public int $pendingCourses = 0;      // to choose + to evaluate: what the student can act on
    public float $evaluationProgress = 0;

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
            return;
        }

        $this->currentAcademicSession = StudentCourseProgress::currentSession($student);

        if (! $this->currentAcademicSession) {
            return;
        }

        $courses = StudentCourseProgress::courses($student, $this->currentAcademicSession);
        $counts  = StudentCourseProgress::counts($courses);

        $this->enrolledSubjects  = $courses->count();
        $this->coursesDone       = $counts[StudentCourseProgress::DONE];
        $this->coursesToChoose   = $counts[StudentCourseProgress::CHOOSE];
        $this->coursesToEvaluate = $counts[StudentCourseProgress::TODO];
        $this->coursesWaiting    = $counts[StudentCourseProgress::WAITING];
        $this->pendingCourses    = $this->coursesToChoose + $this->coursesToEvaluate;

        $this->evaluationProgress = $this->enrolledSubjects > 0
            ? round($this->coursesDone / $this->enrolledSubjects * 100, 1)
            : 0;
    }

    public function render()
    {
        return view('livewire.student.student-dashboard');
    }
}
