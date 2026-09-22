<?php

namespace App\Livewire\Admin\Lecturer;

use App\Models\Evaluate;
use App\Models\Lecturer;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Teaching_Assigment;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\WithPagination;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Title;
use App\Models\Faculty;
use App\Models\Department;
use App\Support\DepartmentTagging;
use App\Support\LoginCodeService;
use App\Support\StaffNumber;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
#[Title('Admin | Lecturer ')]

class LecturerList extends Component
{
    use WithPagination;

    public $search = "";
    public $sortBy = null;
    public $lecturerToDelete = null;
    public $showDeleteConfirm = false;
    public $deletionWarnings = [];
    public $facultyFilter = '';
    public $departmentFilter = '';

    /** '' | tagged | untagged | untagged_teaching — whitelisted in render(). In the URL so the dashboard can link here. */
    #[Url(as: 'tagging')]
    public $taggingFilter = '';

    /**
     * '' | no_email | not_activated — whitelisted in render().
     *
     * Login needs a mailbox: no email means no verification code, which means
     * the lecturer can never sign in. This filter is how that gets found before
     * evaluation week rather than during it.
     */
    #[Url(as: 'account')]
    public $accountFilter = '';

    /** Set-department modal. Both client-writable — re-validated in saveDepartment(). */
    public $editingLecturerId = null;
    public $editDepartmentId = '';


    // reset filter for choosing sort
    public function updatingSortBy()
    {
        $this->resetPage();
    }

    // reset filter for search
    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFacultyFilter()
    {
        $this->resetPage();
    }

    public function updatedFacultyFilter()
    {
        $this->departmentFilter = '';
    }

    public function updatingDepartmentFilter()
    {
        $this->resetPage();
    }

    public function updatingTaggingFilter()
    {
        $this->resetPage();
    }

    /* ---------- Department tagging (admin) ---------- */

    public function openSetDepartment($lecturerId)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $lecturer = Lecturer::findOrFail((int) $lecturerId);

        $this->resetValidation();
        $this->editingLecturerId = $lecturer->lecturer_id;
        $this->editDepartmentId  = $lecturer->department_id ?? '';
    }

    public function closeSetDepartment()
    {
        $this->reset(['editingLecturerId', 'editDepartmentId']);
        $this->resetValidation();
    }

    public function saveDepartment()
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $lecturer = Lecturer::with(['user', 'headedDepartment'])->findOrFail((int) $this->editingLecturerId);

        if (blank($lecturer->faculty_id)) {
            $this->addError('editDepartmentId', 'This lecturer has no faculty. Set the faculty first.');
            return;
        }

        $this->validate([
            'editDepartmentId' => [
                'nullable',
                'integer',
                // Only departments in the lecturer's own faculty.
                Rule::exists('departments', 'department_id')->where('faculty_id', $lecturer->faculty_id),
            ],
        ], [
            'editDepartmentId.exists' => 'That department is not in this lecturer\'s faculty.',
        ]);

        $newDepartmentId = filled($this->editDepartmentId) ? (int) $this->editDepartmentId : null;

        // An HOD must stay in the department they head.
        if ($lecturer->headedDepartment && $newDepartmentId !== (int) $lecturer->headedDepartment->department_id) {
            $this->addError('editDepartmentId', "This lecturer is HOD of {$lecturer->headedDepartment->name}. Remove the HOD appointment first (Department page).");
            return;
        }

        if ($newDepartmentId === $lecturer->department_id) {
            $this->closeSetDepartment();
            return;
        }

        $lecturer->department_id        = $newDepartmentId;
        $lecturer->department_tagged_by = $newDepartmentId ? 'admin' : null;
        $lecturer->department_tagged_at = $newDepartmentId ? now() : null;
        $lecturer->save();

        logger()->info('Lecturer department set by admin', [
            'lecturer_id'   => $lecturer->lecturer_id,
            'department_id' => $newDepartmentId,
            'by_user_id'    => auth()->id(),
        ]);

        Toaster::success($newDepartmentId
            ? "Department updated for {$lecturer->user?->name}."
            : "Department cleared for {$lecturer->user?->name}. They will be asked to choose one at next login.");

        $this->closeSetDepartment();
    }

    public function updatingAccountFilter()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'sortBy', 'facultyFilter', 'departmentFilter', 'taggingFilter', 'accountFilter']);
        $this->resetPage();
    }

    // Method to get unique student evaluations count for a lecturer
    public function getStudentEvaluationCount($lecturerId)
    {
        return Evaluate::where("lecturer_id", $lecturerId)->distinct("student_id")->count("student_id");
    }

    // Alternative method to get detailed evaluation info
    public function getEvaluationDetails($lecturerId)
    {
        $uniqueStudents = Evaluate::where("lecturer_id", $lecturerId)->distinct("student_id")->count("student_id");

        $totalEvaluations = Evaluate::where("lecturer_id", $lecturerId)->count();

        return [
            "unique_students" => $uniqueStudents,
            "total_evaluations" => $totalEvaluations,
        ];
    }

    // Updated confirmDelete method
    public function confirmDelete($lecturer_id)
    {
        $lecturer = Lecturer::with("user")->find($lecturer_id);

        if (!$lecturer) {
            Toaster::error("Lecturer not found");
            return;
        }

        $this->lecturerToDelete = $lecturer;
        $this->deletionWarnings = [];

        // Check for dependencies
        $teachingCount = Teaching_Assigment::where("lecturer_id", $lecturer_id)->count();
        $studentEvaluationCount = $this->getStudentEvaluationCount($lecturer_id);

        if ($teachingCount > 0) {
            $this->deletionWarnings[] = "This lecturer has {$teachingCount} active teaching assignment(s).";
        }

        if ($studentEvaluationCount > 0) {
            $this->deletionWarnings[] = "This lecturer has been evaluated by {$studentEvaluationCount} student(s).";
            $this->deletionWarnings[] = "Deleting will permanently remove all evaluation history.";
        }

        if ($teachingCount > 0 || $studentEvaluationCount > 0) {
            $this->deletionWarnings[] = "This may cause data integrity issues.";
        }

        $this->showDeleteConfirm = true;
    }

    public function cancelDelete()
    {
        $this->lecturerToDelete = null; // Fixed typo
        $this->showDeleteConfirm = false;
        $this->deletionWarnings = [];
    }

    public function delete()
    {
        if (!$this->lecturerToDelete) {
            Toaster::error("No lecturer selected for deletion");
            return;
        }

        try {
            // Get lecturer name from the related user
            $lecturerName = $this->lecturerToDelete->user->name ?? "Unknown Lecturer";

            // Attempt to delete - this will fail if there are FK constraints
            $this->lecturerToDelete->delete();

            Toaster::success("Lecturer '{$lecturerName}' deleted successfully");
        } catch (QueryException $e) {
            // This catches foreign key constraint errors
            if ($e->errorInfo[1] == 1451) {
                // Foreign key constraint fails
                Toaster::error("Cannot delete lecturer: They have active teaching assignments or evaluations. Please remove these dependencies first.");
            } else {
                logger()->error('Lecturer delete failed', ['lecturer_id' => $this->lecturerToDelete?->lecturer_id, 'error' => $e->getMessage()]);
                Toaster::error('The lecturer could not be deleted. The error has been logged.');
            }
        } catch (\Exception $e) {
            // The raw message can carry SQL and table names — log it, don't show it.
            logger()->error('Lecturer delete failed', ['lecturer_id' => $this->lecturerToDelete?->lecturer_id, 'error' => $e->getMessage()]);
            Toaster::error('The lecturer could not be deleted. The error has been logged.');
        }

        $this->cancelDelete();
    }

    // Method to check if lecturer can be safely deleted
    public function canDelete($lecturerId)
    {
        $teachingCount = Teaching_Assigment::where("lecturer_id", $lecturerId)->count();
        $evaluationCount = Evaluate::where("lecturer_id", $lecturerId)->count();

        return $teachingCount === 0 && $evaluationCount === 0;
    }

    // Method to get teaching assignment count
    public function getTeachingAssignmentCount($lecturerId)
    {
        return Teaching_Assigment::where("lecturer_id", $lecturerId)->count();
    }

    // Method to get evaluation count
    public function getEvaluationCount($lecturerId)
    {
        return Evaluate::where("lecturer_id", $lecturerId)->count();
    }

    public function getTeachingSubjects($lecturerId)
    {
        $activeSessionIds = AcademicSession::currentIds();

        if ($activeSessionIds->isEmpty()) {
            return collect();
        }

        return Course::whereHas('teachingAssignments', function ($query) use ($lecturerId, $activeSessionIds) {
            $query->where('lecturer_id', $lecturerId)
                ->whereIn('academic_sessions_id', $activeSessionIds);
        })->get(['course_name', 'course_code']);
    }

    public function resetPassword(int $lecturerId): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $lecturer = Lecturer::with('user')->findOrFail($lecturerId);
        $user = $lecturer->user;

        if (! $user) {
            Toaster::error('This lecturer has no linked user account.');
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

    /**
     * Department report access = being the appointed HOD of the lecturer's own department
     * (departments.head_lecturer_id). Same record the Department page edits, so the two
     * screens can never disagree.
     *
     * ON  → lecturer becomes HOD of their department (replaces any existing HOD).
     * OFF → department's HOD is cleared.
     */
    public function toggleDepartmentReports($lecturerId)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $lecturer = Lecturer::with(['user', 'department.head.user', 'headedDepartment'])->findOrFail((int) $lecturerId);
        $name     = $lecturer->user?->name ?? 'Lecturer';

        // OFF — they currently head a department.
        if ($lecturer->headedDepartment) {
            $department = $lecturer->headedDepartment;
            $department->head_lecturer_id = null;
            $department->save();

            logger()->info('Department report access removed', [
                'lecturer_id' => $lecturer->lecturer_id, 'department_id' => $department->department_id, 'by_user_id' => auth()->id(),
            ]);

            Toaster::success("Department report access removed for {$name}.");
            return;
        }

        // ON — needs a department to report on.
        $department = $lecturer->department;

        if (! $department) {
            Toaster::error("{$name} has no department. Set their department first.");
            return;
        }

        $previous = $department->head;

        $department->head_lecturer_id = $lecturer->lecturer_id; // not fillable — set explicitly
        $department->save();

        logger()->info('Department report access granted', [
            'lecturer_id'          => $lecturer->lecturer_id,
            'department_id'        => $department->department_id,
            'replaced_lecturer_id' => $previous?->lecturer_id,
            'by_user_id'           => auth()->id(),
        ]);

        Toaster::success("{$name} can now view reports for {$department->name}.");

        if ($previous) {
            Toaster::info("{$previous->user?->name} no longer has access (one HOD per department).");
        }
    }

    public function toggleFacultyReports($lecturerId)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $lecturer = Lecturer::with('user', 'faculty')->findOrFail($lecturerId);

        if (blank($lecturer->faculty_id)) {
            Toaster::error("{$lecturer->user?->name} has no faculty assigned.");
            return;
        }

        $lecturer->can_view_faculty_reports = ! $lecturer->can_view_faculty_reports;
        $lecturer->save();

        Toaster::success(
            $lecturer->can_view_faculty_reports
                ? "{$lecturer->user?->name} can now view reports for {$lecturer->faculty->faculty_name}."
                : "Faculty report access removed for {$lecturer->user?->name}."
        );
    }

    public function render()
    {
        $activeSessions = AcademicSession::current()->get();
        $activeSessionIds = $activeSessions->pluck('academic_sessions_id');

        $tagging = in_array($this->taggingFilter, ['tagged', 'untagged', 'untagged_teaching'], true)
            ? $this->taggingFilter
            : '';

        $account = in_array($this->accountFilter, ['no_email', 'not_activated'], true)
            ? $this->accountFilter
            : '';

        $lecturers = Lecturer::query()
            ->with(["user", "faculty", "department.head.user", "headedDepartment"])

            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('user', function ($userQuery) {
                        $userQuery->where('name', 'like', '%' . $this->search . '%')
                            ->orWhere('email', 'like', '%' . $this->search . '%');
                    })
                        ->orWhere('staff_number', 'like', '%' . $this->search . '%')
                        // "0132" typed from a staff card still finds the stored "132".
                        ->orWhere('staff_number', StaffNumber::normalize($this->search));
                });
            })

            ->when($this->sortBy === 'name_asc', function ($query) {
                $query->join('users', 'lecturers.users_id', '=', 'users.id')
                    ->orderBy('users.name', 'asc')
                    ->select('lecturers.*');
            })

            ->when($this->sortBy === 'name_desc', function ($query) {
                $query->join('users', 'lecturers.users_id', '=', 'users.id')
                    ->orderBy('users.name', 'desc')
                    ->select('lecturers.*');
            })
            ->when($this->facultyFilter, fn ($q) =>
                $q->where('faculty_id', $this->facultyFilter))

            ->when($this->departmentFilter, fn ($q) =>
                $q->where('department_id', $this->departmentFilter))

            ->when($tagging === 'tagged',   fn ($q) => $q->whereNotNull('lecturers.department_id'))
            ->when($tagging === 'untagged', fn ($q) => $q->whereNull('lecturers.department_id'))
            ->when($tagging === 'untagged_teaching', fn ($q) => $q
                ->whereNull('lecturers.department_id')
                ->whereHas('teachingAssignments', fn ($t) => $t->whereIn('academic_sessions_id', $activeSessionIds)))

            ->when($account === 'no_email', fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->whereNull('email')->orWhere('email', '')))
            ->when($account === 'not_activated', fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->whereNull('password')->orWhere('password', '')))

            ->when($this->sortBy === 'staff_asc', fn ($q) => $q->orderBy('staff_number', 'asc'))
            ->when($this->sortBy === 'staff_desc', fn ($q) => $q->orderBy('staff_number', 'desc'))

            ->withCount([
                "teachingAssignments as subjects_count" => function ($q) use ($activeSessionIds) {
                    $q->whereIn("academic_sessions_id", $activeSessionIds);
                },
            ])

            ->paginate(10);

        return view("livewire.admin.lecturer.lecturerlist", [
            "lecturers"      => $lecturers,
            "activeSessions" => $activeSessions,
            "faculties"      => Faculty::orderBy('faculty_name')->get(),
            "departments"    => $this->facultyFilter
                ? Department::where('faculty_id', $this->facultyFilter)->orderBy('name')->get()
                : collect(),
            "orphanCount" => Lecturer::whereNull('faculty_id')->count(),
            "noEmailCount" => Lecturer::whereHas('user', fn ($u) => $u->whereNull('email')->orWhere('email', ''))->count(),
            "untaggedTeachingCount" => DepartmentTagging::untaggedTeachingCount($activeSessionIds),
            "editing" => $this->editingLecturerId
                ? Lecturer::with(['user', 'faculty', 'department', 'headedDepartment'])->find((int) $this->editingLecturerId)
                : null,
            "editDepartments" => $this->editingLecturerId
                ? Department::where('faculty_id', Lecturer::whereKey((int) $this->editingLecturerId)->value('faculty_id'))->orderBy('name')->get()
                : collect(),
        ]);
    }
}
