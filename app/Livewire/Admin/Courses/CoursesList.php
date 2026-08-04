<?php

namespace App\Livewire\Admin\Courses;

use App\Models\Course;
use App\Models\Programme;
use App\Models\Faculty;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Admin | Courses')]
class CoursesList extends Component
{
    use WithPagination;

    public $search = '';
    public $programmeFilter = '';
    public $facultyFilter = '';
    public $sortBy = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingProgrammeFilter()
    {
        $this->resetPage();
    }

    public function updatingFacultyFilter()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'programmeFilter', 'facultyFilter', 'sortBy']);
        $this->resetPage();
    }

    public function render()
    {
       $courses = Course::query()
    ->with(['programmes.faculty'])
    ->withCount(['programmes', 'teachingAssignments', 'enrollments'])

    ->when($this->search, function ($query) {
        $query->where(function ($q) {
            $q->where('course_name', 'like', '%'.$this->search.'%')
              ->orWhere('course_code', 'like', '%'.$this->search.'%');
        });
    })

    // was: ->where('programme_id', $this->programmeFilter)
    ->when($this->programmeFilter, function ($query) {
        $query->whereHas('programmes', fn ($q) => $q->where('programmes.programme_id', $this->programmeFilter));
    })

    // was: ->whereHas('programme.faculty', ...)
    ->when($this->facultyFilter, function ($query) {
        $query->whereHas('programmes', fn ($q) => $q->where('programmes.faculty_id', $this->facultyFilter));
    })

    ->paginate(10);

        return view('livewire.admin.courses.courses-list', [
            'programmes' => Programme::orderBy('programme_name')->get(),
            'faculties'  => Faculty::orderBy('faculty_name')->get(),
            'courses'    => $courses,
        ]);
    }
}
