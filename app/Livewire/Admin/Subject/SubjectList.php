<?php

namespace App\Livewire\Admin\Subject;

use App\Models\Course;
use App\Models\Subject;
use App\Models\Subject_Enrollment;
use App\Models\Teaching_Assigment;
use Livewire\Attributes\Title;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\WithPagination;

#[Title('Admin | Subject')]
class SubjectList extends Component
{
    use WithPagination;
    public $search = '';
    public $sortBy = null;
    public $courseFilter = null;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCourseFilter()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'courseFilter', 'sortBy']);
        $this->resetPage();
    }

    // Add these properties for deletion confirmation
    public $subjectToDelete = null;
    public $showDeleteConfirm = false;
    public $deletionWarnings = [];

    public function confirmDelete($subject_id)
    {
        $subject = Subject::find($subject_id); // Fixed: capitalized Subject

        if (!$subject) {
            Toaster::error('Subject not found');
            return;
        }

        $this->subjectToDelete = $subject;
        $this->deletionWarnings = [];

        // Check for dependencies
        $teachingCount = Teaching_Assigment::where('subject_id', $subject_id)->count();
        $enrollmentCount = Subject_Enrollment::where('subject_id', $subject_id)->count();

        if ($teachingCount > 0 || $enrollmentCount > 0) {
            $this->deletionWarnings[] = "This subject has {$teachingCount} teaching assignment(s) and {$enrollmentCount} enrollment(s) attached to it.";
            $this->deletionWarnings[] = 'Deleting this subject will affect these assignments/enrollments and may cause data integrity issues.';
        }

        $this->showDeleteConfirm = true;
    }

    public function cancelDelete()
    {
        $this->subjectToDelete = null;
        $this->showDeleteConfirm = false;
        $this->deletionWarnings = [];
    }

    public function delete($subject_id = null)
    {
        // Fixed: added parameter option
        // Use the stored subject or find by ID
        $subject = $this->subjectToDelete ?? Subject::find($subject_id);

        if (!$subject) {
            Toaster::error('Subject not found');
            return;
        }

        try {
            $subjectName = $subject->subject_name;
            $subject->delete();
            Toaster::success("Subject '{$subjectName}' deleted successfully");
        } catch (\Exception $e) {
            // This will catch the foreign key constraint error
            if (str_contains($e->getMessage(), 'foreign key constraint')) {
                Toaster::error('Cannot delete subject: It has teaching assignments or enrollments attached to it. Please remove or reassign them first.');
            } else {
                Toaster::error('An error occurred while deleting the subject: ' . $e->getMessage());
            }
        } finally {
            $this->cancelDelete();
        }
    }

    public function canDelete($subjectId)
    {
        $teachingCount = Teaching_Assigment::where('subject_id', $subjectId)->count();
        $enrollmentCount = Subject_Enrollment::where('subject_id', $subjectId)->count();

        return $teachingCount === 0 && $enrollmentCount === 0;
    }

    // Method to get total dependency count for a subject
    public function getTotalCount($subjectId)
    {
        $teachingCount = Teaching_Assigment::where('subject_id', $subjectId)->count();
        $enrollmentCount = Subject_Enrollment::where('subject_id', $subjectId)->count();

        return $teachingCount + $enrollmentCount;
    }

    public function render()
    {
        $subjects = Subject::query()
            ->with(['course'])
            // Search by subject name
            ->when($this->search, function ($query) {
                $query->where('subject_name', 'like', '%' . $this->search . '%')
                    ->orWhere('subject_code', 'like', '%' . $this->search . '%');
            })

            // Filter by course
            ->when($this->courseFilter, function ($query) {
                $query->where('courses_id', $this->courseFilter);
            })

            // Sort by subject name (case-insensitive)
            ->when($this->sortBy === 'name_asc', function ($query) {
                $query->orderByRaw('LOWER(subject_name) ASC');
            })

            ->when($this->sortBy === 'name_desc', function ($query) {
                $query->orderByRaw('LOWER(subject_name) DESC');
            })

            // Sort by subject code (case-insensitive)
            ->when($this->sortBy === 'code_asc', function ($query) {
                $query->orderByRaw('LOWER(subject_code) ASC');
            })

            ->when($this->sortBy === 'code_desc', function ($query) {
                $query->orderByRaw('LOWER(subject_code) DESC');
            })

            ->paginate(10);

        $courses = Course::all();

        return view('livewire.admin.subject.subjectlist', [
            'courses' => $courses,
            'subjects' => $subjects,
        ]);
    }
}
