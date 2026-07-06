<?php

namespace App\Livewire\Admin\Semester;

use Livewire\Component;
use App\Models\Semester;
use Masmerise\Toaster\Toaster;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
#[Title('Admin | Edit Semester')]

class EditSemester extends Component
{
    public $semester_id;
    public $academic_year = '';
    public $term = '';
    public $programme_type = '';
    public $start_date = '';
    public $end_date = '';
    public $status = 'N';

    protected $rules = [
        'academic_year'  => 'required|string',
        'term'           => 'required|integer|min:1|max:3',
        'programme_type' => 'nullable|in:diploma,certificate,degree,masters',
        'start_date'     => 'required|date',
        'end_date'       => 'required|date|after:start_date',
        'status'         => 'required|in:Y,N',
    ];

    protected $messages = [
        'end_date.after' => 'End date must be after start date.',
        'term.min'       => 'Term must be 1, 2, or 3.',
        'term.max'       => 'Term must be 1, 2, or 3.',
    ];

    public function mount($semester_id)
    {
        $semester = Semester::findOrFail($semester_id);

        $this->semester_id    = $semester->semester_id;
        $this->academic_year  = $semester->academic_year;
        $this->term           = $semester->term;
        $this->programme_type = $semester->programme_type ?? '';
        $this->start_date     = $semester->start_date;
        $this->end_date       = $semester->end_date;
        $this->status         = $semester->status;
    }

    public function getAcademicYearOptions()
    {
        $currentYear = date('Y');
        $options = [];

        for ($i = -2; $i <= 2; $i++) {
            $year     = $currentYear + $i;
            $nextYear = $year + 1;
            $options[$year . '/' . $nextYear] = $year . '/' . $nextYear;
        }

        return $options;
    }

    public function update()
    {
        $this->validate();

        try {
            DB::beginTransaction();

            // Check for duplicate academic_year + term + programme_type
            // but exclude the current semester being edited
            $exists = Semester::where('academic_year', $this->academic_year)
                ->where('term', $this->term)
                ->where('programme_type', $this->programme_type ?: null)
                ->where('semester_id', '!=', $this->semester_id)
                ->exists();

            if ($exists) {
                $this->addError('term', 'This semester already exists for the selected academic year and programme type.');
                return;
            }

            // If setting to active, deactivate other semesters of same programme type only
            if ($this->status === 'Y') {
                Semester::where('status', 'Y')
                    ->where('programme_type', $this->programme_type ?: null)
                    ->where('semester_id', '!=', $this->semester_id)
                    ->update(['status' => 'N']);
            }

            Semester::where('semester_id', $this->semester_id)->update([
                'academic_year'  => $this->academic_year,
                'term'           => $this->term,
                'programme_type' => $this->programme_type ?: null,
                'start_date'     => $this->start_date,
                'end_date'       => $this->end_date,
                'status'         => $this->status,
            ]);

            DB::commit();

            Toaster::success('Semester updated successfully!');

            if ($this->status === 'Y') {
                $programmeLabel = $this->programme_type ? ucfirst($this->programme_type) : 'General';
                Toaster::info($programmeLabel . ': ' . $this->academic_year . ' - Semester ' . $this->term . ' is now active.');
            }

            return redirect()->route('admin.semester.semesterlist');

        } catch (\Exception $e) {
            DB::rollback();
            Toaster::error('Failed to update semester: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.admin.semester.editsemester');
    }
}
