<?php

namespace App\Livewire\Admin\Student;

use App\Models\Semester;
use App\Models\Student;
use App\Models\Evaluate;
use App\Models\Subject;
use Masmerise\Toaster\Toaster;
use App\Models\Subject_Enrollment;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
#[Title('Admin | Student ')]

class StudentList extends Component
{
    use WithPagination;

    public $search = '';
    public $sortBy = null;
    public $facultyFilter = null;
    public $courseFilter = null;

    public $studentToDelete = null;
    public $showDeleteConfirm = false;
    public $deletionWarnings = [];

    // Method to get unique subject enrollments count for a student
    public function getSubjectEnrollmentCount($studentId)
    {
        return Subject_Enrollment::where('student_id', $studentId)->count();
    }

    // Method to get evaluation count for a student
    public function getStudentEvaluationCount($studentId)
    {
        return Evaluate::where('student_id', $studentId)->count();
    }

    // Alternative method to get detailed enrollment info
    public function getEnrollmentDetails($studentId)
    {
        $subjectEnrollments = Subject_Enrollment::where('student_id', $studentId)->count();
        $evaluationCount = Evaluate::where('student_id', $studentId)->count();

        return [
            'subject_enrollments' => $subjectEnrollments,
            'student_evaluations' => $evaluationCount
        ];
    }

    // Updated confirmDelete method
    public function confirmDelete($student_id)
    {
        $student = Student::with('user')->find($student_id);

        if (!$student) {
            Toaster::error('Student not found');
            return;
        }

        $this->studentToDelete = $student;
        $this->deletionWarnings = [];

        // Check for dependencies
        $enrollmentCount = $this->getSubjectEnrollmentCount($student_id);
        $evaluationCount = $this->getStudentEvaluationCount($student_id);

        if ($enrollmentCount > 0) {
            $this->deletionWarnings[] = "This student is enrolled in {$enrollmentCount} subject(s).";
        }

        if ($evaluationCount > 0) {
            $this->deletionWarnings[] = "This student has submitted {$evaluationCount} evaluation(s).";
            $this->deletionWarnings[] = "Deleting will permanently remove all evaluation responses.";
        }

        if ($enrollmentCount > 0 || $evaluationCount > 0) {
            $this->deletionWarnings[] = "This may cause data integrity issues.";
        }

        $this->showDeleteConfirm = true;
    }

    public function cancelDelete()
    {
        $this->studentToDelete = null;
        $this->showDeleteConfirm = false;
        $this->deletionWarnings = [];
    }

    public function delete()
    {
        if (!$this->studentToDelete) {
            Toaster::error('No student selected for deletion');
            return;
        }

        try {
            // Get student name from the related user
            $studentName = $this->studentToDelete->user->name ?? 'Unknown Student';

            // Attempt to delete - this will fail if there are FK constraints
            $this->studentToDelete->delete();

            Toaster::success("Student '{$studentName}' deleted successfully");
        } catch (\Illuminate\Database\QueryException $e) {
            // This catches foreign key constraint errors
            if ($e->errorInfo[1] == 1451) { // Foreign key constraint fails
                Toaster::error('Cannot delete student: They have active subject enrollments or evaluations. Please remove these dependencies first.');
            } else {
                Toaster::error('An error occurred while deleting the student: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            Toaster::error('An unexpected error occurred: ' . $e->getMessage());
        }

        $this->cancelDelete();
    }

    // Method to check if student can be safely deleted
    public function canDelete($studentId)
    {
        $enrollmentCount = Subject_Enrollment::where('student_id', $studentId)->count();
        $evaluationCount = Evaluate::where('student_id', $studentId)->count();

        return ($enrollmentCount === 0 && $evaluationCount === 0);
    }

    // Method to get subject enrollment count
    public function getEnrollmentCount($studentId)
    {
        return Subject_Enrollment::where('student_id', $studentId)->count();
    }

    // Method to get evaluation count
    public function getEvaluationCount($studentId)
    {
      return Evaluate::where('student_id', $studentId)
                   ->groupBy('subject_id')
                   ->count();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'sortBy']);
        $this->resetPage();
    }

    public function getEnrolledSubjects($studentId)
    {
        $currentSemester = Semester::current()->first();

        if (!$currentSemester) {
            return collect(); // Return empty collection if no current semester
        }

        // Get subjects through subject enrollments for current semester
        return Subject::whereHas('enrollments', function ($query) use ($studentId, $currentSemester) {
            $query->where('student_id', $studentId)
                ->where('semester_id', $currentSemester->semester_id);
        })->get(['subject_name', 'subject_code']); // Only select needed fields for performance
    }

    public function render()
    {
        $currentSemester = Semester::current()->first();

        $students = Student::query()
            ->with(['user', 'course.faculty'])
            ->whereHas('user', function ($query) {
                $query->where('role', 'student');
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('user', function ($userQuery) {
                        $userQuery->where('name', 'like', '%' . $this->search . '%');
                    })
                        ->orWhere('matric_number', 'like', '%' . $this->search . '%');
                });
            })
            // Sort by name (requires join with users table)
            ->when($this->sortBy === 'name_asc', function ($query) {
                $query->join('users', 'student.users_id', '=', 'users.id')
                    ->orderBy('users.name', 'asc') // Order by user name, not staff_number
                    ->select('student.*');
            })

            ->when($this->sortBy === 'name_desc', function ($query) {
                $query->join('users', 'student.users_id', '=', 'users.id')
                    ->orderBy('users.name', 'desc') // Order by user name, not staff_number
                    ->select('student.*');
            })
            ->withCount([
                'enrollments as subjects_count' => function ($q) use ($currentSemester) {
                    if ($currentSemester) {
                        $q->where('semester_id', $currentSemester->semester_id);
                    }
                }
            ])
            ->when($this->sortBy === 'matric_asc', function ($query) {
                $query->orderBy('matric_number', 'asc');
            })
            ->when($this->sortBy === 'matric_desc', function ($query) {
                $query->orderBy('matric_number', 'desc');
            })
            ->paginate(10);

        return view('livewire.admin.student.studentlist', [
            'students' => $students,
            'currentSemester' => $currentSemester,
        ]);
    }
}
