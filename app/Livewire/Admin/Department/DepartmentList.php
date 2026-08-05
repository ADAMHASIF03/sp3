<?php

namespace App\Livewire\Admin\Department;

use Livewire\Component;
use App\Models\Department;
use App\Models\Faculty;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Admin | Department')]
class DepartmentList extends Component
{
    use WithPagination;

    public $search = '';
    public $facultyFilter = '';
    public $sortBy = '';

    public function updatingSearch() { $this->resetPage(); }
    public function updatingFacultyFilter() { $this->resetPage(); }
    public function updatingSortBy() { $this->resetPage(); }

    public function clearFilters()
    {
        $this->reset(['search', 'facultyFilter', 'sortBy']);
        $this->resetPage();
    }

    public function render()
    {
        $departments = Department::query()
            ->with('faculty')
            ->withCount('lecturers')

            ->when($this->search, fn ($q) => $q->where(function ($sub) {
                $sub->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%");
            }))

            ->when($this->facultyFilter, fn ($q) =>
                $q->where('faculty_id', $this->facultyFilter))

            ->when($this->sortBy === 'name_asc',  fn ($q) => $q->orderBy('name', 'asc'))
            ->when($this->sortBy === 'name_desc', fn ($q) => $q->orderBy('name', 'desc'))
            ->when($this->sortBy === 'code_asc',  fn ($q) => $q->orderBy('code', 'asc'))
            ->when($this->sortBy === 'code_desc', fn ($q) => $q->orderBy('code', 'desc'))
            ->when(blank($this->sortBy),          fn ($q) => $q->orderBy('name'))

            ->paginate(10);

        return view('livewire.admin.department.department-list', [
            'departments' => $departments,
            'faculties'   => Faculty::orderBy('faculty_name')->get(),
            'emptyCount'  => Department::doesntHave('lecturers')->count(),
        ]);
    }
}
