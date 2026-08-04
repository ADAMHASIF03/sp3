<?php

namespace App\Livewire\Admin\Programme;

use App\Models\Programme;
use App\Models\Faculty;
use App\Models\ProgrammeType;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Admin | Programme')]
class ProgrammeList extends Component
{
    use WithPagination;

    public $search = '';
    public $facultyFilter = '';
    public $programmeTypeFilter = '';
    public $levelFilter = '';
    public $sortBy = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFacultyFilter()
    {
        $this->resetPage();
    }

    public function updatingProgrammeTypeFilter()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function updatingLevelFilter()   // ← add
{
    $this->resetPage();
}

    public function clearFilters()
    {
        $this->search = '';
        $this->facultyFilter = '';
        $this->programmeTypeFilter = '';
        $this->levelFilter = '';
        $this->sortBy = '';
        $this->resetPage();
    }



    public function render()
    {
        $programmes = Programme::query()
            ->with(['faculty', 'programmeType'])
            ->withCount('courses')

            // Search by programme name, code, or faculty name
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('programme_name', 'like', '%' . $this->search . '%')
                      ->orWhere('programme_code', 'like', '%' . $this->search . '%')
                      ->orWhereHas('faculty', function ($facultyQuery) {
                          $facultyQuery->where('faculty_name', 'like', '%' . $this->search . '%');
                      });
                });
            })

            ->when($this->facultyFilter, function ($query) {
                $query->where('faculty_id', $this->facultyFilter);
            })

            ->when($this->programmeTypeFilter, function ($query) {
                $query->where('programme_type_id', $this->programmeTypeFilter);
            })

            ->when($this->sortBy === 'name_asc', function ($query) {
                $query->orderByRaw('LOWER(programme_name) ASC');
            })

            ->when($this->sortBy === 'name_desc', function ($query) {
                $query->orderByRaw('LOWER(programme_name) DESC');
            })

            ->when($this->levelFilter, function ($query) {          // ← add
                $query->where('level', $this->levelFilter);
            })

            ->paginate(10);

            return view('livewire.admin.programme.programme-list', [
                'faculties'      => Faculty::all(),
                'programmeTypes' => ProgrammeType::orderBy('name')->get(),
                'levels'         => Programme::query()               // ← add
                    ->whereNotNull('level')
                    ->where('level', '!=', '')
                    ->distinct()
                    ->orderBy('level')
                    ->pluck('level'),
                'programmes'     => $programmes,
            ]);
    }
}
