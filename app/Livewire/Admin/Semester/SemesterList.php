<?php

namespace App\Livewire\Admin\Semester;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Semester ')]

class SemesterList extends Component
{
    use WithPagination;

    public $search = '';
    public $perPage = 10;
    public $filterProgramme = '';

    protected $paginationTheme = 'bootstrap';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function toggleStatus($semesterId)
    {
        try {
            DB::beginTransaction();

            $semester = Semester::findOrFail($semesterId);

            if ($semester->status === 'N') {
                // Deactivate all other semesters first
                Semester::where('status', 'Y')
                    ->where('programme_type', $semester->programme_type)
                    ->update(['status' => 'N']);

                 $semester->update(['status' => 'Y']);

                DB::commit();

                 // Show which programme type was activated 👈 UPDATED
                $programmeLabel = $semester->programme_type
                    ? ucfirst($semester->programme_type)
                    : 'General';


                Toaster::success('Semester activated successfully!');
                Toaster::info('Active semester: ' . $semester->academic_year . ' - Semester ' . $semester->term);
            } else {
                // Deactivate this semester
                $semester->update(['status' => 'N']);

                DB::commit();

                Toaster::success('Semester deactivated successfully!');
            }
        } catch (\Exception $e) {
            DB::rollback();

            Toaster::error('Failed to update semester status: ' . $e->getMessage());

            logger()->error('Semester toggle error:', [
                'semester_id' => $semesterId,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
        }
    }

    public function render()
    {
        $semesters = Semester::when($this->search, function ($query) {
            return $query->where('academic_year', 'like', '%' . $this->search . '%')
                ->orWhere('term', 'like', '%' . $this->search . '%');
        })
        ->when($this->filterProgramme, function ($query) { // 👈 NEW
                return $query->where('programme_type', $this->filterProgramme);
        })
        ->paginate($this->perPage);

        return view('livewire.admin.semester.semesterlist', compact('semesters'));
    }
}
