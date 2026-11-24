<?php

namespace App\Livewire\Admin\Lecturer;

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Lecturer;
use App\Support\LoginCodeService;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Lecturers.
 *
 * The list is LecturerTable (PowerGrid). Its row Actions menu dispatches
 * events here; this page shows the confirmation (Flux modal) where one is
 * needed and makes the change. So the rules for each action live in one
 * place, and the table never changes data itself.
 *
 * Security (CLAUDE.md): every public method is an HTTP endpoint and every
 * public property is client-writable.
 *  - Each method checks the user is an admin and looks the lecturer up again.
 *  - The lecturer a modal is about ($editingLecturerId, $selectedId) is
 *    #[Locked]: only the server sets it.
 *  - $editDepartmentId is validated against the lecturer's own faculty.
 *  - The old per-row helpers (evaluation counts, subjects, canDelete) and the
 *    unused delete endpoints were removed: they were public, unchecked, and
 *    ran 3–5 queries per row from Blade.
 */
#[Title('Admin | Lecturer')]
class LecturerList extends Component
{
    /** Set-department modal: the lecturer being edited. Set by the server only. */
    #[Locked]
    public ?int $editingLecturerId = null;

    /** Set-department modal: chosen department. Client-writable: validated in saveDepartment(). */
    public $editDepartmentId = '';

    /** Reset-password / replace-HOD confirmations: the lecturer. Set by the server only. */
    #[Locked]
    public ?int $selectedId = null;

    /* ------------------------------------------------------------ set department */

    #[On('lecturer-set-department')]
    public function openSetDepartment($lecturerId)
    {
        $this->authorizeAdmin();

        $lecturer = Lecturer::findOrFail((int) $lecturerId);

        $this->resetValidation();
        $this->editingLecturerId = $lecturer->lecturer_id;
        $this->editDepartmentId  = $lecturer->department_id ?? '';

        $this->modal('set-department')->show();
    }

    /** Runs when the modal closes (Cancel, Esc, click outside): forget the form. */
    public function closeSetDepartment()
    {
        $this->reset(['editingLecturerId', 'editDepartmentId']);
        $this->resetValidation();
    }

    public function saveDepartment()
    {
        $this->authorizeAdmin();
        abort_unless($this->editingLecturerId, 404);

        $lecturer = Lecturer::with(['user', 'headedDepartment'])->findOrFail($this->editingLecturerId);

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
            $this->finishSetDepartment();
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

        Flux::toast(
            text: $newDepartmentId
                ? "Department updated for {$lecturer->user?->name}."
                : "Department cleared for {$lecturer->user?->name}. They will be asked to choose one at next login.",
            variant: 'success',
        );

        $this->finishSetDepartment();
        $this->refreshTable();
    }

    /* ------------------------------------------------------------ reset password */

    #[On('lecturer-confirm-reset-password')]
    public function confirmResetPassword(int $lecturerId): void
    {
        $this->authorizeAdmin();

        $this->selectedId = Lecturer::findOrFail($lecturerId)->lecturer_id;
        unset($this->selected);

        $this->modal('reset-password')->show();
    }

    public function resetSelectedPassword(): void
    {
        $this->authorizeAdmin();
        abort_unless($this->selectedId, 404);

        $this->resetPassword($this->selectedId);
        $this->modal('reset-password')->close();
    }

    public function resetPassword(int $lecturerId): void
    {
        $this->authorizeAdmin();

        $lecturer = Lecturer::with('user')->findOrFail($lecturerId);
        $user     = $lecturer->user;

        if (! $user) {
            Flux::toast(text: 'This lecturer has no linked user account.', variant: 'danger');
            return;
        }

        $user->update(['password' => null]);

        // Any code already sitting in their inbox is void — the next login
        // issues a fresh one.
        app(LoginCodeService::class)->revokeAll($user);

        logger()->info('Lecturer password reset by admin', [
            'lecturer_id' => $lecturer->lecturer_id,
            'by_user_id'  => auth()->id(),
        ]);

        if (blank($user->email)) {
            Flux::toast(
                heading: "Password cleared for {$user->name}",
                text: 'They have no email address, so they cannot receive a verification code and cannot sign in until one is set.',
                variant: 'warning',
            );
        } else {
            Flux::toast(
                text: "Password reset for {$user->name}. They'll verify by email and choose a new one at next login.",
                variant: 'success',
            );
        }

        $this->refreshTable();
    }

    /* ------------------------------------------------------------ report access */

    /**
     * From the Actions menu. Giving access when the department already has
     * another HOD replaces them, so that one case asks first; removing, or
     * giving access to a department with no HOD, happens straight away.
     */
    #[On('lecturer-department-reports')]
    public function requestDepartmentReports(int $lecturerId): void
    {
        $this->authorizeAdmin();

        $lecturer = Lecturer::with(['department', 'headedDepartment'])->findOrFail($lecturerId);

        $replacing = ! $lecturer->headedDepartment
            && $lecturer->department
            && $lecturer->department->head_lecturer_id
            && (int) $lecturer->department->head_lecturer_id !== $lecturer->lecturer_id;

        if ($replacing) {
            $this->selectedId = $lecturer->lecturer_id;
            unset($this->selected);
            $this->modal('replace-hod')->show();

            return;
        }

        $this->toggleDepartmentReports($lecturer->lecturer_id);
    }

    public function confirmDepartmentReports(): void
    {
        $this->authorizeAdmin();
        abort_unless($this->selectedId, 404);

        $this->toggleDepartmentReports($this->selectedId);

        $this->selectedId = null;
        $this->modal('replace-hod')->close();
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
        $this->authorizeAdmin();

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

            Flux::toast(text: "Department report access removed for {$name}.", variant: 'success');
            $this->refreshTable();

            return;
        }

        // ON — needs a department to report on.
        $department = $lecturer->department;

        if (! $department) {
            Flux::toast(text: "{$name} has no department. Set their department first.", variant: 'danger');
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

        if ($previous) {
            Flux::toast(
                heading: "{$name} can now view reports for {$department->name}.",
                text: "{$previous->user?->name} no longer has access (one HOD per department).",
                variant: 'success',
            );
        } else {
            Flux::toast(text: "{$name} can now view reports for {$department->name}.", variant: 'success');
        }

        $this->refreshTable();
    }

    #[On('lecturer-faculty-reports')]
    public function toggleFacultyReports($lecturerId)
    {
        $this->authorizeAdmin();

        $lecturer = Lecturer::with('user', 'faculty')->findOrFail((int) $lecturerId);

        if (blank($lecturer->faculty_id)) {
            Flux::toast(text: "{$lecturer->user?->name} has no faculty assigned.", variant: 'danger');
            return;
        }

        $lecturer->can_view_faculty_reports = ! $lecturer->can_view_faculty_reports;
        $lecturer->save();

        logger()->info('Faculty report access changed', [
            'lecturer_id' => $lecturer->lecturer_id,
            'enabled'     => $lecturer->can_view_faculty_reports,
            'by_user_id'  => auth()->id(),
        ]);

        Flux::toast(
            text: $lecturer->can_view_faculty_reports
                ? "{$lecturer->user?->name} can now view reports for {$lecturer->faculty->faculty_name}."
                : "Faculty report access removed for {$lecturer->user?->name}.",
            variant: 'success',
        );

        $this->refreshTable();
    }

    /* ------------------------------------------------------------ view */

    /** The lecturer a confirmation modal is about (reset password / replace HOD). */
    #[Computed]
    public function selected(): ?Lecturer
    {
        return $this->selectedId
            ? Lecturer::with(['user', 'department.head.user'])->find($this->selectedId)
            : null;
    }

    public function render()
    {
        $editing = $this->editingLecturerId
            ? Lecturer::with(['user', 'faculty', 'department', 'headedDepartment'])->find($this->editingLecturerId)
            : null;

        return view('livewire.admin.lecturer.lecturerlist', [
            'isAdmin'         => (bool) auth()->user()?->isAdmin(),
            'activeSessions'  => AcademicSession::current()->get(['academic_sessions_id', 'academic_year', 'term']),
            'editing'         => $editing,
            'editDepartments' => $editing?->faculty_id
                ? Department::where('faculty_id', $editing->faculty_id)->orderBy('name')->get(['department_id', 'name', 'code'])
                : collect(),
            'selected'        => $this->selected,
        ]);
    }

    /* ------------------------------------------------------------ helpers */

    private function finishSetDepartment(): void
    {
        $this->closeSetDepartment();
        $this->modal('set-department')->close();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    private function refreshTable(): void
    {
        $this->dispatch('pg:eventRefresh-lecturer-table');
    }
}
