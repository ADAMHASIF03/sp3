<?php

namespace App\Livewire\Lecturer;

use App\Models\Lecturer;
use App\Models\Semester;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Illuminate\Database\Eloquent\Builder;

#[Title('Lecturer | SubjectList ')]
class TeachingAssignment extends Component
{
    use WithPagination;

    public $statusFilter = '';

    private function getCurrentLecturer()
    {
        return Lecturer::where('users_id', Auth::id())->firstOrFail();
    }

    private function getCurrentSemester()
    {
        return Semester::current()->first();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    private function getTeachingAssignmentsWithEnrollmentCounts($lecturerId)
    {
        return Teaching_Assigment::with(['semester', 'subject'])
            ->withCount([
                'enrollments as enrollments_count' => function ($q) {
                    $q->whereColumn('subject_enrollment.semester_id', 'teaching_assignments.semester_id');
                }
            ])
            ->where('lecturer_id', $lecturerId)
            ->when(
                $this->statusFilter !== '',
                fn($q) =>
                $q->whereHas(
                    'semester',
                    fn($sub) =>
                    $sub->where('status', $this->statusFilter)
                )
            )
            ->paginate(10);
    }

    public function render()
    {
        $lecturer = $this->getCurrentLecturer();
        $currentSemester = $this->getCurrentSemester();
        $teachingAssignments = $this->getTeachingAssignmentsWithEnrollmentCounts($lecturer->lecturer_id);

        return view('livewire.lecturer.teaching-assignment', [
            'teachingAssignments' => $teachingAssignments,
            'lecturer' => $lecturer,
            'currentSemester' => $currentSemester
        ]);
    }
}
