<?php

namespace App\Livewire\Admin\Faculty;

use App\Models\Programme;
use App\Models\Faculty;
use App\Models\Lecturer;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
#[Title('Admin | Faculty ')]


class FacultyList extends Component
{
    use WithPagination;
    public $facultyToDelete = null;
    public $showDeleteConfirm = false;
    public $deletionWarnings = [];

    public function confirmDelete($faculty_id)
    {
        $faculty = Faculty::find($faculty_id);

        if (!$faculty) {
            Toaster::error('faculty not found');
            return;
        }

        $this->facultyToDelete = $faculty;
        $this->deletionWarnings = [];

        // Check for dependencies
        $lecturerCount = Lecturer::whereHas('department', fn ($q) => $q->where('faculty_id', $facultyId))->count();
        $courseCount = Programme::where('faculty_id', $faculty_id)->count();


        if ($lecturerCount > 0 || $courseCount > 0) {
            $this->deletionWarnings[] = "This faculty has {$lecturerCount} lecturer and {$courseCount} programmes  attached to it.";
            $this->deletionWarnings[] = "Deleting this faculty will affect these lecturers/programmes  and may cause data integrity issues.";
        }

        $this->showDeleteConfirm = true;
    }

    public function cancelDelete()
    {
        $this->facultyToDelete = null;
        $this->showDeleteConfirm = false;
        $this->deletionWarnings = [];
    }


    public function delete($facultyId)
    {
        try {
            $faculty = Faculty::find($facultyId);
            $facultyName = $faculty->faculty_name;
            $faculty->delete();

            Toaster::success("Faculty '{$facultyName}' deleted successfully");
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'foreign key constraint')) {
                Toaster::error('Cannot delete faculty: It has dependencies attached to it.');
            } else {
                Toaster::error('An error occurred while deleting the faculty.');
            }
        }
    }

    // Method to check if course can be safely deleted
    public function canDelete($facultyId)
    {
        $lecturerCount = Lecturer::whereHas('department', fn ($q) => $q->where('faculty_id', $facultyId))->count();
        $courseCount = Programme::where('faculty_id', $facultyId)->count();

        return ($lecturerCount === 0 && $courseCount === 0);
    }

    // Method to get subject count for a course
    public function getFacultyCount($facultyId)
    {
        $lecturerCount = Lecturer::whereHas('department', fn ($q) => $q->where('faculty_id', $facultyId))->count();
        $courseCount = Programme::where('faculty_id', $facultyId)->count();

        return $lecturerCount + $courseCount;
    }

    public function render()
    {
        $facultys = Faculty::select('faculty_id', 'faculty_name', 'faculty_code')->paginate(10);

        return view('livewire.admin.faculty.facultylist', [
            'facultys' => $facultys
        ]);
    }
}
