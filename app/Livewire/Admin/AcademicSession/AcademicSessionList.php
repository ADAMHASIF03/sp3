<?php

namespace App\Livewire\Admin\AcademicSession;

use App\Models\AcademicSession;
use App\Models\ProgrammeType;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Support\DepartmentTagging;
use Masmerise\Toaster\Toaster;

#[Title('Admin | Academic Session')]
class AcademicSessionList extends Component
{
    use WithPagination;

    public $search = '';
    public $programmeTypeFilter = '';
    public $statusFilter = '';
    public $sortBy = '';
    public $recentlyChangedId = null;
    public $evaluationFilter = '';


    public function updatingEvaluationFilter()
    {
        $this->recentlyChangedId = null;
        $this->resetPage();
    }
    public function updatingSearch()
    {
        $this->recentlyChangedId = null;
        $this->resetPage();
    }

    public function updatingProgrammeTypeFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'programmeTypeFilter', 'statusFilter', 'sortBy']);
        $this->resetPage();
    }

    public function toggleStatus($sessionId)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $session = AcademicSession::with('programmeType')->findOrFail($sessionId);

        if ($session->status === 'Y') {
            Toaster::info('This session is already active.');
            return;
        }

        if (is_null($session->programme_type_id)) {
            Toaster::error('Cannot activate: this session has no programme type set.');
            return;
        }

        $snapshotted = 0;

        try {
            DB::transaction(function () use ($session, &$snapshotted) {
                $closingIds = AcademicSession::where('status', 'Y')
                    ->where('programme_type_id', $session->programme_type_id)
                    ->where('academic_sessions_id', '!=', $session->academic_sessions_id)
                    ->lockForUpdate()
                    ->pluck('academic_sessions_id');

                // Save each lecturer's department onto the sessions being replaced,
                // BEFORE they close — from here on HOD reports for those sessions
                // no longer move when a lecturer changes department.
                $snapshotted = DepartmentTagging::snapshotSessions($closingIds);

                // Deactivate the current active session for the SAME programme type,
                // and close its evaluation window so no stale 'Y' is left behind.
                AcademicSession::whereIn('academic_sessions_id', $closingIds)
                    ->update(['status' => 'N', 'evaluation_open' => 'N']);

                $session->update(['status' => 'Y']);

            $this->recentlyChangedId = $session->academic_sessions_id;

            });

            Toaster::success('Academic session activated.');

            logger()->info('Departments saved for replaced session(s)', [
                'activated_session_id' => $session->academic_sessions_id,
                'rows_saved'           => $snapshotted,
                'by_user_id'           => auth()->id(),
            ]);
            Toaster::info(
                ($session->programmeType->name ?? 'Unknown') . ': ' .
                $session->academic_year . ' — Semester ' . $session->term
            );
        } catch (\Throwable $e) {
            Toaster::error('Failed to activate the session. The error has been logged.');
            logger()->error('AcademicSession activation error', [
                'academic_sessions_id' => $sessionId,
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ]);
        }
    }

    public function toggleEvaluation($sessionId)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $session = AcademicSession::with('programmeType')->findOrFail($sessionId);
        $this->recentlyChangedId = $session->academic_sessions_id;

        if ($session->status !== 'Y') {
            Toaster::error('Only the current session can have its evaluation window changed.');
            return;
        }

        try {
            $opening = $session->evaluation_open !== 'Y';

            $session->update(['evaluation_open' => $opening ? 'Y' : 'N']);

            $typeName = $session->programmeType->name ?? 'this programme type';

            if ($opening) {
                Toaster::success('Evaluation opened for ' . $typeName . '.');
            } else {
                Toaster::success('Evaluation closed for ' . $typeName . '.');
                Toaster::info('Students can no longer submit. Existing submissions and reports are unaffected.');

                $untagged = DepartmentTagging::untaggedTeachingCount([$session->academic_sessions_id]);
                if ($untagged > 0) {
                    Toaster::warning("{$untagged} lecturer(s) teaching this session still have no department. Tag them before activating the next session.");
                }
            }

            logger()->info('Evaluation window changed', [
                'academic_sessions_id' => $session->academic_sessions_id,
                'programme_type_id'    => $session->programme_type_id,
                'evaluation_open'      => $opening ? 'Y' : 'N',
                'by_user_id'           => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Toaster::error('Failed to update the evaluation window. The error has been logged.');
            logger()->error('Evaluation window error', [
                'academic_sessions_id' => $sessionId,
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ]);
        }
    }
    public function render()
    {
        $sessions = AcademicSession::query()
            ->with('programmeType')

            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('academic_year', 'like', '%' . $this->search . '%')
                      ->orWhere('session_code', 'like', '%' . $this->search . '%')
                      ->orWhere('term', 'like', '%' . $this->search . '%');
                });
            })

            ->when($this->programmeTypeFilter, function ($query) {
                $query->where('programme_type_id', $this->programmeTypeFilter);
            })

            ->when($this->statusFilter, function ($query) {
                $query->where('status', $this->statusFilter);
            })

            ->when($this->evaluationFilter, function ($query) {
                    $query->where('evaluation_open', $this->evaluationFilter);
                })

            ->when($this->sortBy === 'date_asc', fn($q) => $q->orderBy('start_date', 'asc'))
            ->when($this->sortBy === 'date_desc', fn($q) => $q->orderBy('start_date', 'desc'))
            ->when($this->sortBy === 'year_asc', fn($q) => $q->orderBy('academic_year', 'asc')->orderBy('term', 'asc'))
            ->when($this->sortBy === 'year_desc', fn($q) => $q->orderBy('academic_year', 'desc')->orderBy('term', 'desc'))

            // Default: active first, then newest
            ->when($this->sortBy === '', function ($query) {
                $query->orderBy('start_date', 'desc');
            })

            ->paginate(10);

        // Untagged lecturers per ACTIVE session — shown in the close-evaluation and
        // activate modals (activating a new session closes the active one of that type).
        $activeSessions   = AcademicSession::where('status', 'Y')->get(['academic_sessions_id', 'programme_type_id']);
        $untaggedBySession = DepartmentTagging::untaggedTeachingCountBySession($activeSessions->pluck('academic_sessions_id'));

        $untaggedByProgrammeType = $activeSessions
            ->groupBy('programme_type_id')
            ->map(fn ($group) => $group->sum(fn ($s) => $untaggedBySession[$s->academic_sessions_id] ?? 0));

        return view('livewire.admin.academic-session.academic-session-list', [
            'programmeTypes'          => ProgrammeType::orderBy('name')->get(),
            'sessions'                => $sessions,
            'untaggedBySession'       => $untaggedBySession,
            'untaggedByProgrammeType' => $untaggedByProgrammeType,
        ]);
    }
}
