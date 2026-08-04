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

    public function updatingSearch()
    {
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
        try {
            DB::beginTransaction();

            $session = AcademicSession::findOrFail($sessionId);

            if ($session->status === 'Y') {
                DB::rollBack();
                Toaster::info('This session is already active.');
                return;
            }

            // Guard: the "one active per programme type" rule can't apply without a type
            if (is_null($session->programme_type_id)) {
                DB::rollBack();
                Toaster::error('Cannot activate: this session has no programme type set.');
                return;
            }

            // Deactivate the current active session for the SAME programme type
            AcademicSession::where('status', 'Y')
                ->where('programme_type_id', $session->programme_type_id)
                ->where('academic_sessions_id', '!=', $session->academic_sessions_id)
                ->update(['status' => 'N']);

            $session->update(['status' => 'Y']);

            DB::commit();

            Toaster::success('Academic session activated.');
            Toaster::info(
                ($session->programmeType->name ?? 'Unknown') . ': ' .
                $session->academic_year . ' — Semester ' . $session->term
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Toaster::error('Failed to activate session: ' . $e->getMessage());
            logger()->error('AcademicSession activation error', [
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

            ->when($this->sortBy === 'date_asc', fn($q) => $q->orderBy('start_date', 'asc'))
            ->when($this->sortBy === 'date_desc', fn($q) => $q->orderBy('start_date', 'desc'))
            ->when($this->sortBy === 'year_asc', fn($q) => $q->orderBy('academic_year', 'asc')->orderBy('term', 'asc'))
            ->when($this->sortBy === 'year_desc', fn($q) => $q->orderBy('academic_year', 'desc')->orderBy('term', 'desc'))

            // Default: active first, then newest
            ->when($this->sortBy === '', function ($query) {
                $query->orderByRaw("status = 'Y' DESC")
                      ->orderBy('start_date', 'desc');
            })

            ->paginate(10);

        return view('livewire.admin.academic-session.academic-session-list', [
            'programmeTypes' => ProgrammeType::orderBy('name')->get(),
            'sessions'       => $sessions,
        ]);
    }
}
