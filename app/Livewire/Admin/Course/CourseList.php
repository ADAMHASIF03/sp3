<?php

namespace App\Livewire\Admin\Course;

use Livewire\Attributes\Title;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Subject;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\WithPagination;

#[Title('Admin | Course ')]

class CourseList extends Component
{
    use WithPagination;

    public $search = '';
    public $facultyFilter = '';
    public $sortBy = '';

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFacultyFilter()
    {
        $this->resetPage();
    }

    // Clear all filters
    public function clearFilters()
    {
        $this->search = '';
        $this->facultyFilter = '';
        $this->sortBy = '';
        $this->resetPage();
    }

    public $courseToDelete = null;
    public $showDeleteConfirm = false;
    public $deletionWarnings = [];

    public function confirmDelete($courses_id)
    {
        $course = Course::find($courses_id);

        if (!$course) {
            Toaster::error('Course not found');
            return;
        }

        $this->courseToDelete = $course;
        $this->deletionWarnings = [];

        // Check for dependencies
        $subjectCount = Subject::where('courses_id', $courses_id)->count();

        if ($subjectCount > 0) {
            $this->deletionWarnings[] = "This course has {$subjectCount} subject(s) attached to it.";
            $this->deletionWarnings[] = "Deleting this course will affect these subjects and may cause data integrity issues.";
        }

        $this->showDeleteConfirm = true;
    }

    public function cancelDelete()
    {
        $this->courseToDelete = null;
        $this->showDeleteConfirm = false;
        $this->deletionWarnings = [];
    }

    public function delete($courses_id)
    {
        $course = Course::find($courses_id);
        if (!$course) {
            Toaster::error('Course not found');
            return;
        }
        try {
            $courseName = $course->courses_name;
            $course->delete();
            Toaster::success("Course '{$courseName}' deleted successfully");

        } catch (\Exception $e) {
            // This will catch the foreign key constraint error
            if (str_contains($e->getMessage(), 'foreign key constraint')) {
                Toaster::error('Cannot delete course: It has subjects attached to it. Please remove or reassign the subjects first.');
            } else {
                Toaster::error('An error occurred while deleting the course: ' . $e->getMessage());
            }
        } finally {
            $this->cancelDelete();
        }
    }

    // Method to check if course can be safely deleted
    public function canDelete($courseId)
    {
        return Subject::where('courses_id', $courseId)->count() === 0;
    }

    // Method to get subject count for a course
    public function getSubjectCount($courseId)
    {
        return Subject::where('courses_id', $courseId)->count();
    }

    public function render()
    {
        $faculties = Faculty::all(); // Changed to get all faculties for dropdown

        $courses = Course::query()
            ->with(['faculty']) // Load faculty relationship

            // Search by course name, course code, or faculty name
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('courses_name', 'like', '%' . $this->search . '%')
                      ->orWhere('courses_code', 'like', '%' . $this->search . '%')
                      ->orWhereHas('faculty', function ($facultyQuery) {
                          $facultyQuery->where('faculty_name', 'like', '%' . $this->search . '%');
                      });
                });
            })

            // Filter by faculty
            ->when($this->facultyFilter, function ($query) {
                $query->where('faculty_id', $this->facultyFilter);
            })

            // Sort by course name (A to Z)
            ->when($this->sortBy === 'name_asc', function ($query) {
                $query->orderByRaw('LOWER(courses_name) ASC');
            })

            // Sort by course name (Z to A)
            ->when($this->sortBy === 'name_desc', function ($query) {
                $query->orderByRaw('LOWER(courses_name) DESC');
            })

            ->paginate(10);

        return view('livewire.admin.course.courselist', [
            'faculties' => $faculties,
            'courses' => $courses
        ]);
    }
}
