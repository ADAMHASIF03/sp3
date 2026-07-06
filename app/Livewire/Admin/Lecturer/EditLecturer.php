<?php

namespace App\Livewire\Admin\Lecturer;

use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Subject;
use App\Models\Semester;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Title;

#[Title('Admin | Lecturer ')]

class EditLecturer extends Component
{
    public $lecturer_id;
    public $full_name;
    public $staff_number;
    public $email;
    public $facultys;
    public $faculty_id;
    public $users_id;

    // New properties for subject assignment
    public Collection $subjects;
    public $semesters = [];
    public $selected_subjects = [];
    public $selected_semester_id;
    public $max_subjects = 4;
    public $min_subjects = 1;
    public $current_assignments  = [];
    public $subjectSearch = '';
    public $activeTab = 'profile';
    public $currentSemester;

    public function mount($lecturer_id)
    {
        $lecturer = Lecturer::with('user')->findOrFail($lecturer_id);

        $this->lecturer_id = $lecturer->lecturer_id;
        $this->staff_number = $lecturer->staff_number;
        $this->faculty_id = $lecturer->faculty_id;
        $this->users_id = $lecturer->users_id;

        // Get user data from relationship
        $this->full_name = $lecturer->user->name;
        $this->email = $lecturer->user->email;

        // Load data for dropdowns
        $this->facultys = Faculty::select('faculty_id', 'faculty_name')->get();
        $this->subjects = Subject::select('subject_id', 'subject_name', 'subject_code')->get();
        $this->currentSemester = Semester::where('status', 'Y')->first();
        $this->selected_semester_id = $this->currentSemester ? $this->currentSemester->semester_id : null;


        $this->loadCurrentAssignments();

         if ($this->selected_semester_id) {
            $subjects = Teaching_Assigment::where('lecturer_id', $this->lecturer_id)
                ->where('semester_id', $this->selected_semester_id)
                ->pluck('subject_id')
                ->toArray();

            $this->selected_subjects = $subjects;
        }
    }

    public function loadCurrentAssignments()
    {
        $this->current_assignments = Teaching_Assigment::where('lecturer_id', $this->lecturer_id)
            ->where('semester_id', $this->selected_semester_id)
            ->with(['subject', 'semester'])
            ->get()
            ->toArray();
    }

    public function loadSemesterSubjects()
    {

        // Reset selections
        $this->selected_subjects = [];

        if ($this->selected_semester_id) {
            $subjects = Teaching_Assigment::where('lecturer_id', $this->lecturer_id)
                ->where('semester_id', $this->selected_semester_id)
                ->pluck('subject_id')
                ->toArray();

            $this->selected_subjects = $subjects;

            Log::info('Loaded subjects for semester', [
                'semester' => $this->selected_semester_id,
                'subjects' => $subjects
            ]);
        }

        $this->loadCurrentAssignments();
    }


    public function updatedSelectedSemesterId()
    {
        if ($this->selected_semester_id) {
            // Load assignments for this semester (this now sets selected_subjects too)
            $this->loadCurrentAssignments($this->selected_semester_id);
        } else {
            // Clear when no semester chosen
            $this->loadCurrentAssignments(null);
        }
    }

    public function updatedSelectedSubjects()
    {
        Log::info('Selected subjects updated:', $this->selected_subjects);

        // Add max selection validation
        if (count($this->selected_subjects) > $this->max_subjects) {
            $this->selected_subjects = array_slice($this->selected_subjects, 0, $this->max_subjects);
            Toaster::warning("Maximum {$this->max_subjects} subjects allowed.");
        }
    }

    public function assignSubjects()
    {

        Log::info('Selected subjects before validation:', [
            'selected_subjects' => $this->selected_subjects,
            'count' => count($this->selected_subjects ?? [])
        ]);

        if (empty($this->selected_subjects)) {
            Log::error('Selected subjects is empty on form submission!');
            Toaster::error('No subjects selected. Please select at least one subject.');
            return;
        }

        $this->validate([
            'selected_subjects' => "required|array|min:{$this->min_subjects}|max:{$this->max_subjects}",
            'selected_semester_id' => 'required|exists:semester,semester_id'
        ], [
            'selected_subjects.min' => "Lecturer must be assigned at least {$this->min_subjects} subject(s)",
            'selected_subjects.max' => "Lecturer cannot be assigned more than {$this->max_subjects} subjects"
        ]);

        Log::info('Validation passed!');

        try {
            // Remove existing assignments for this semester
            Teaching_Assigment::where('lecturer_id', $this->lecturer_id)
                ->where('semester_id', $this->selected_semester_id)
                ->delete();

            // Create new assignments
            foreach ($this->selected_subjects as $subject_id) {
                $result = Teaching_Assigment::create([
                    'lecturer_id' => $this->lecturer_id,
                    'subject_id' => $subject_id,
                    'semester_id' => $this->selected_semester_id
                ]);

                // Debug: Check if creation was successful
                Log::info('Created assignment', ['assignment_id' => $result->id]);
            }
            Toaster::success('Subject assignments updated successfully!');
            $this->loadCurrentAssignments();

        } catch (\Exception $e) {
            Log::error('Assignment error: ' . $e->getMessage());
            Toaster::error('Failed to update subject assignments: ' . $e->getMessage());
        }
    }

    public function removeAssignment($assignment_id)
    {
        try {
            Teaching_Assigment::findOrFail($assignment_id)->delete();
            $this->loadCurrentAssignments($this->selected_semester_id);
            Toaster::success('Assignment removed successfully!');
        } catch (\Exception $e) {
            Toaster::error('Failed to remove assignment: ' . $e->getMessage());
        }
    }

        public function getFilteredSubjects()
    {
        if (empty($this->subjectSearch)) {
            return $this->subjects;
        }

        return $this->subjects->filter(function ($subject) {
            return str_contains(strtolower($subject->subject_name), strtolower($this->subjectSearch)) ||
                str_contains(strtolower($subject->subject_code), strtolower($this->subjectSearch));
        });
    }


    public function switchTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function update()
    {
        $this->validate([
            'full_name' => 'required|string',
            'staff_number' => 'required|string',
            'email' => 'required|email',
            'faculty_id' => 'required|int',
        ]);

        // Update lecturer table
        $lecturer = Lecturer::findOrFail($this->lecturer_id);
        $lecturer->update([
            'staff_number' => $this->staff_number,
            'faculty_id' => $this->faculty_id,
        ]);

        // Update user table through relationship
        $lecturer->user->update([
            'name' => $this->full_name,
            'email' => $this->email,
        ]);

        Toaster::success('Lecturer Updated Successfully!');
        return redirect()->route('admin.Lecturer.Lecturerlist');
    }


    public function render()
    {
        return view('livewire.admin.lecturer.editlecturer');
    }
}
