<?php

namespace App\Livewire\Admin\Semester;

use Livewire\Component;
use App\Models\Semester;
use Masmerise\Toaster\Toaster;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
#[Title('Admin | Semester ')]


class AddSemester extends Component
{
    public $academic_year = '';
    public $term = '';
    public $start_date = '';
    public $end_date = '';
    public $status = 'N';
    public $programme_type = '';

    protected $rules = [
        'academic_year' => 'required|string',
        'term' => 'required|integer|min:1|max:3',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after:start_date',
        'status' => 'required|in:Y,N',
        'programme_type' => 'nullable|in:diploma,certificate,degree,masters'
    ];

    protected $messages = [
        'end_date.after' => 'End date must be after start date.',
        'term.min' => 'Term must be 1, 2, or 3.',
        'term.max' => 'Term must be 1, 2, or 3.',
    ];

    public function getAcademicYearOptions()
    {
        $currentYear = date('Y');
        $options = [];

        for ($i = -2; $i <= 2; $i++) {
            $year = $currentYear + $i;
            $nextYear = $year + 1;
            $options[$year . '/' . $nextYear] = $year . '/' . $nextYear;
        }

        return $options;
    }

    public function submit()
    {
        $this->validate();

        try {
            DB::beginTransaction();

            // Check for duplicate academic_year + term combination
            $exists = Semester::where('academic_year', $this->academic_year)
                ->where('term', $this->term)
                ->where('programme_type', $this->programme_type ?: null)
                ->exists();

            if ($exists) {
                $this->addError('term', 'This semester already exists for the selected academic year.');
                return;
            }

            // If status is Y, deactivate all other semesters
            if ($this->status === 'Y') {
                Semester::where('status', 'Y')
                ->where('programme_type', $this->programme_type ?: null)
                ->update(['status' => 'N']);
            }

            // Create new semester
            Semester::create([
                'academic_year' => $this->academic_year,
                'term' => $this->term,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
                'status' => $this->status,
                'programme_type' => $this->programme_type ?: null,
            ]);

            DB::commit();

            Toaster::success('Semester created successfully!');

            if ($this->status === 'Y') {
                Toaster::info('This semester is now active.');
            }

            return redirect()->route('admin.semester.semesterlist');
        } catch (\Exception $e) {
            DB::rollback();
            Toaster::error('Failed to create semester: ' . $e->getMessage());

        }
    }

    public function render()
    {
        return view('livewire.admin.semester.addsemester');
    }
}
