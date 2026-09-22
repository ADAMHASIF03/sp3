<?php

namespace App\Livewire\Admin\Student;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\Evaluate;
use App\Models\Course;
use Masmerise\Toaster\Toaster;
use App\Models\Subject_Enrollment;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use App\Models\User;
use App\Models\Faculty;
use App\Models\Programme;
use App\Support\LoginCodeService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

#[Title('Admin | Student ')]

class StudentList extends Component
{
    use WithPagination;

    public $search = '';
    public $sortBy = null;
    public $facultyFilter = null;
    public $programmeFilter = '';

    /**
     * '' | no_email | not_activated — whitelisted in render().
     *
     * A student with no email cannot receive a verification code, so they
     * cannot sign in and cannot evaluate anyone. Findable from here.
     */
    #[Url(as: 'account')]
    public $accountFilter = '';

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
                logger()->error('Student delete failed', ['student_id' => $this->studentToDelete?->student_id, 'error' => $e->getMessage()]);
                Toaster::error('The student could not be deleted. The error has been logged.');
            }
        } catch (\Exception $e) {
            // The raw message can carry SQL and table names — log it, don't show it.
            logger()->error('Student delete failed', ['student_id' => $this->studentToDelete?->student_id, 'error' => $e->getMessage()]);
            Toaster::error('The student could not be deleted. The error has been logged.');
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
                   ->groupBy('course_id')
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
        $this->reset(['search', 'sortBy', 'facultyFilter', 'programmeFilter', 'accountFilter']);
        $this->resetPage();
    }

    public function updatingAccountFilter()
    {
        $this->resetPage();
    }

    public function updatingFacultyFilter()
    {
        $this->resetPage();
    }

    public function updatedFacultyFilter()
    {
        $this->programmeFilter = '';
    }

    public function updatingProgrammeFilter()
    {
        $this->resetPage();
    }

    public function getEnrolledSubjects($studentId)
    {
        $activeSessionIds = AcademicSession::currentIds();

        if ($activeSessionIds->isEmpty()) {
            return collect();
        }

        return Course::whereHas('enrollments', function ($query) use ($studentId, $activeSessionIds) {
            $query->where('student_id', $studentId)
                ->whereIn('academic_sessions_id', $activeSessionIds);
        })->get(['course_name', 'course_code']);
    }

    public function resetPassword(int $studentId): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $student = Student::with('user')->findOrFail($studentId);
        $user = $student->user;

        if (! $user) {
            Toaster::error('This student has no linked user account.');
            return;
        }

        $user->update(['password' => null]);

        // Any code already sitting in their inbox is void — the next login
        // issues a fresh one.
        app(LoginCodeService::class)->revokeAll($user);

        if (blank($user->email)) {
            Toaster::warning("Password cleared for {$user->name}, but they have no email address — they cannot receive a verification code and will not be able to sign in until one is set.");

            return;
        }

        Toaster::success("Password reset for {$user->name}. They'll verify by email and choose a new one at next login.");
    }

    public function resetAllStudentPasswords(): void
    {
        // hard guard — admin only, method is directly callable
        abort_unless(auth()->user()->isAdmin(), 403);

        // scoped to students ONLY. Lecturers and admins are never touched.
        $count = User::where('role', 'Student')->update(['password' => null]);

        // Every outstanding student code is dead too, or an old email could
        // still be used to claim a freshly-reset account.
        DB::table('login_codes')
            ->join('users', 'users.id', '=', 'login_codes.user_id')
            ->where('users.role', 'Student')
            ->whereNull('login_codes.consumed_at')
            ->whereNull('login_codes.voided_at')
            ->update(['login_codes.voided_at' => now(), 'login_codes.updated_at' => now()]);

        Toaster::success("{$count} student account(s) reset. Each student will verify by email and choose a new password at next login.");
    }


   public function render()
    {
    $activeSessions = AcademicSession::current()->get();
    $activeSessionIds = $activeSessions->pluck('academic_sessions_id');

    $account = in_array($this->accountFilter, ['no_email', 'not_activated'], true)
        ? $this->accountFilter
        : '';

    $students = Student::query()
        ->with(['user', 'programme.faculty'])
            ->whereHas('user', function ($query) {
                $query->where('role', 'student');
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('user', function ($userQuery) {
                        $userQuery->where('name', 'like', '%' . $this->search . '%')
                            ->orWhere('email', 'like', '%' . $this->search . '%');
                    })
                        ->orWhere('matric_number', 'like', '%' . $this->search . '%');
                });
            })

            ->when($account === 'no_email', fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->whereNull('email')->orWhere('email', '')))
            ->when($account === 'not_activated', fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->whereNull('password')->orWhere('password', '')))

            ->when($this->facultyFilter, fn ($q) => $q->whereHas('programme',
                fn ($sub) => $sub->where('faculty_id', $this->facultyFilter)))

            ->when($this->programmeFilter, fn ($q) =>
                $q->where('programme_id', $this->programmeFilter))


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
            'enrollments as subjects_count' => function ($q) use ($activeSessionIds) {
                    $q->whereIn('academic_sessions_id', $activeSessionIds);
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
        'students'       => $students,
        'activeSessions' => $activeSessions,
        'faculties'      => Faculty::orderBy('faculty_name')->get(),
        'programmes'     => $this->facultyFilter
            ? Programme::where('faculty_id', $this->facultyFilter)->orderBy('programme_name')->get()
            : collect(),
        'noEmailCount'   => Student::whereHas('user', fn ($u) => $u->whereNull('email')->orWhere('email', ''))->count(),
        ]);
    }
}
