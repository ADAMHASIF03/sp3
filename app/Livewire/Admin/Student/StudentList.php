<?php

namespace App\Livewire\Admin\Student;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Support\LoginCodeService;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Students.
 *
 * The list is StudentTable (PowerGrid). Its row Actions menu dispatches an
 * event here; this page confirms in a Flux modal and resets the password.
 *
 * Removed on 23 Nov 2026:
 *  - "Reset all student passwords": SMTP is configured, so a student who is
 *    locked out recovers by email. One click that wipes every student
 *    password is too dangerous to keep as a public endpoint.
 *  - The per-row helpers (enrolment / evaluation counts, subjects, canDelete)
 *    and the unused delete endpoints: public, unchecked, and 2–4 queries per
 *    row from Blade. The table counts subjects in its own query.
 *
 * Security (CLAUDE.md): every public method is an HTTP endpoint and every
 * public property is client-writable. Each method checks the user is an admin
 * and looks the student up again; the student a confirmation is about
 * ($selectedId) is #[Locked].
 */
#[Title('Admin | Student')]
class StudentList extends Component
{
    /** Reset-password confirmation: the student. Set by the server only. */
    #[Locked]
    public ?int $selectedId = null;

    #[On('student-confirm-reset-password')]
    public function confirmResetPassword(int $studentId): void
    {
        $this->authorizeAdmin();

        $this->selectedId = Student::findOrFail($studentId)->student_id;
        unset($this->selected);

        $this->modal('reset-password')->show();
    }

    public function resetSelectedPassword(): void
    {
        $this->authorizeAdmin();
        abort_unless($this->selectedId, 404);

        $this->resetPassword($this->selectedId);

        $this->selectedId = null;
        $this->modal('reset-password')->close();
    }

    public function resetPassword(int $studentId): void
    {
        $this->authorizeAdmin();

        $student = Student::with('user')->findOrFail($studentId);
        $user    = $student->user;

        if (! $user) {
            Flux::toast(text: 'This student has no linked user account.', variant: 'danger');
            return;
        }

        $user->update(['password' => null]);

        // Any code already sitting in their inbox is void — the next login
        // issues a fresh one.
        app(LoginCodeService::class)->revokeAll($user);

        logger()->info('Student password reset by admin', [
            'student_id' => $student->student_id,
            'by_user_id' => auth()->id(),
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

        $this->dispatch('pg:eventRefresh-student-table');
    }

    /** The student the confirmation modal is about. */
    #[Computed]
    public function selected(): ?Student
    {
        return $this->selectedId
            ? Student::with('user')->find($this->selectedId)
            : null;
    }

    public function render()
    {
        return view('livewire.admin.student.studentlist', [
            'isAdmin'        => (bool) auth()->user()?->isAdmin(),
            'activeSessions' => AcademicSession::current()->with('programmeType:id,name')->get(),
            'selected'       => $this->selected,
        ]);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }
}
