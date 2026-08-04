<?php

namespace App\Livewire\Admin\Lecturer;

use Livewire\Component;
use App\Models\Lecturer;
use App\Models\AcademicSession;
use App\Models\Course;
use Livewire\Attributes\Title;

#[Title('Admin | Lecturer Detail')]
class LecturerShow extends Component
{
    public Lecturer $lecturer;

    public function mount(Lecturer $lecturer): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $this->lecturer = $lecturer->load(['user', 'faculty', 'department']);
    }

    public function render()
    {
        $sessions = AcademicSession::current()->get();

        $courses = Course::whereHas('teachingAssignments', function ($q) use ($sessions) {
            $q->where('lecturer_id', $this->lecturer->lecturer_id)
            ->whereIn('academic_sessions_id', $sessions->pluck('academic_sessions_id'));
        })->get(['course_id', 'course_name', 'course_code']);

        return view('livewire.admin.lecturer.lecturer-show', [
            'sessions' => $sessions,
            'courses'  => $courses,
        ]);
    }
}
