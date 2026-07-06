<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use App\Models\Teaching_Assigment;
use App\Models\Semester;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;

#[Title('Lecturer | Dashboard')]
class LecturerDashboard extends Component
{
    public $lecturerName;
    public $currentSemester;
    public $subjectsTeaching;
    public $totalStudentsTaught;
    public $evaluationResponseRate; 
    public $activeAssignments;

    public function mount()
    {
        $this->loadDashboardData();
        $this->lecturerName = Auth::user()->name ?? 'Lecturer';
    }

    public function loadDashboardData()
    {
        // Get current semester
        $this->currentSemester = Semester::where('status', 'Y')->first();

        if (!$this->currentSemester) {
            $this->subjectsTeaching = 0;
            $this->totalStudentsTaught = 0;
            $this->evaluationResponseRate = 0;
            $this->activeAssignments = 0;
            return;
        }

        // Get current lecturer ID
        $lecturerId = Auth::user()->lecturer->lecturer_id ?? null;

        if (!$lecturerId) {
            $this->subjectsTeaching = 0;
            $this->totalStudentsTaught = 0;
            $this->evaluationResponseRate = 0;
            $this->activeAssignments = 0;
            return;
        }

        // Count subjects teaching in current semester
        $this->subjectsTeaching = Teaching_Assigment::where('lecturer_id', $lecturerId)
            ->where('semester_id', $this->currentSemester->semester_id)
            ->count();

        // Get subject IDs that this lecturer teaches
        $subjectIds = Teaching_Assigment::where('lecturer_id', $lecturerId)
            ->where('semester_id', $this->currentSemester->semester_id)
            ->pluck('subject_id')
            ->toArray();

        // Count total students enrolled in lecturer's subjects
        $totalEnrolled = DB::table('subject_enrollment')
            ->whereIn('subject_id', $subjectIds)
            ->where('semester_id', $this->currentSemester->semester_id)
            ->distinct('student_id')
            ->count('student_id');

        $this->totalStudentsTaught = $totalEnrolled;

        // Count students who have submitted evaluations
        // Use DISTINCT because each student submits multiple rows (one per question)
        $studentsEvaluated = DB::table('evaluation')
            ->where('lecturer_id', $lecturerId)
            ->where('semester_id', $this->currentSemester->semester_id)
            ->distinct('student_id')
            ->count('student_id');

        // Calculate response rate
        $this->evaluationResponseRate = $totalEnrolled > 0
            ? round(($studentsEvaluated / $totalEnrolled) * 100, 1)
            : 0;

        // Active assignments
        $this->activeAssignments = $this->subjectsTeaching;
    }

    public function render()
    {
        return view('livewire.lecturer.lecturer-dashboard');
    }
}
