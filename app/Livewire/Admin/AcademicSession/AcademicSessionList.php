<?php

namespace App\Livewire\Admin\AcademicSession;

use App\Models\AcademicSession;
use App\Models\ProgrammeType;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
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
        $session = AcademicSession::with('programmeType')->findOrFail($sessionId);

        if ($session->status === 'Y') {
            Toaster::info('This session is already active.');
            return;
        }

        if (is_null($session->programme_type_id)) {
            Toaster::error('Cannot activate: this session has no programme type set.');
            return;
        }

        try {
            DB::transaction(function () use ($session) {
                // Deactivate the current active session for the SAME programme type,
                // and close its evaluation window so no stale 'Y' is left behind.
                AcademicSession::where('status', 'Y')
                    ->where('programme_type_id', $session->programme_type_id)
                    ->where('academic_sessions_id', '!=', $session->academic_sessions_id)
                    ->update(['status' => 'N', 'evaluation_open' => 'N']);

                $session->update(['status' => 'Y']);

            $this->recentlyChangedId = $session->academic_sessions_id;

            });

            Toaster::success('Academic session activated.');
            Toaster::info(
                ($session->programmeType->name ?? 'Unknown') . ': ' .
                $session->academic_year . ' — Semester ' . $session->term
            );
        } catch (\Throwable $e) {
            Toaster::error('Failed to activate session: ' . $e->getMessage());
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
            }

            logger()->info('Evaluation window changed', [
                'academic_sessions_id' => $session->academic_sessions_id,
                'programme_type_id'    => $session->programme_type_id,
                'evaluation_open'      => $opening ? 'Y' : 'N',
                'by_user_id'           => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Toaster::error('Failed to update evaluation window: ' . $e->getMessage());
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

        return view('livewire.admin.academic-session.academic-session-list', [
            'programmeTypes' => ProgrammeType::orderBy('name')->get(),
            'sessions'       => $sessions,
        ]);
    }
}
