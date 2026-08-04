<?php

namespace App\Livewire\Admin\Student;

use Livewire\Component;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Models\Course;
use Livewire\Attributes\Title;

#[Title('Admin | Student Detail')]
class StudentShow extends Component
{
    public Student $student;

    public function mount(Student $student): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $this->student = $student->load(['user', 'programme.faculty']);
    }

    public function render()
    {
        $session = AcademicSession::currentFor($this->student->programme?->programme_type_id);

        $courses = collect();
        if ($session) {
            $courses = Course::whereHas('enrollments', function ($q) use ($session) {
                $q->where('student_id', $this->student->student_id)
                ->where('academic_sessions_id', $session->academic_sessions_id);
            })->get(['course_id', 'course_name', 'course_code']);
        }

        return view('livewire.admin.student.student-show', [
            'session' => $session,
            'courses' => $courses,
        ]);
    }
}
