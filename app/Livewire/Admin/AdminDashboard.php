<?php

namespace App\Livewire\Admin;
use Livewire\Component;
use Livewire\Attributes\Title;
use App\Models\Student;
use App\Models\Lecturer;
use App\Models\Course;
use App\Models\Subject;
use App\Models\Semester;
use App\Models\LecturerInvitation;
use App\Models\StudentInvitation;
use Illuminate\Support\Facades\Auth;
#[Title('Admin | Dashboard ')]


class AdminDashboard extends Component
{
    public $totalStudents;
    public $totalLecturers;
    public $totalCourses;
    public $totalSubjects;
    public $pendingStudentInvitations;
    public $pendingLecturerInvitations;
    public $userName;
    public $currentSemester;

    public function mount()
    {
        $this->loadDashboardData();
        $this->userName = Auth::user()->name ?? 'Admin';
    }

    public function loadDashboardData()
    {
        // Basic counts
        $this->totalStudents = Student::count();
        $this->totalLecturers = Lecturer::count();
        $this->totalCourses = Course::count();
        $this->totalSubjects = Subject::count();

        // Current semester data
        $this->currentSemester = Semester::where('status', 'Y')->first();

        // Pending invitations (only valid/non-expired ones)
        $this->pendingStudentInvitations = StudentInvitation::where('expires_at', '>', now())->count();
        $this->pendingLecturerInvitations = LecturerInvitation::where('expires_at', '>', now())->count();
    }

    public function render()
    {
        return view('livewire.admin.admin-dashboard');
    }
}
