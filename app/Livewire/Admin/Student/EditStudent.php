<?php

namespace App\Livewire\Admin\Student;

use App\Models\Course;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subject_Enrollment;
use Livewire\Component;
use Illuminate\Support\Facades\Log;
use Masmerise\Toaster\Toaster;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Title;
#[Title('Admin | Student ')]

class EditStudent extends Component
{
    public $student_id;
    public $full_name;
    public $matric_number;
    public $email;
    public $courses;
    public $courses_id;
    public $users_id;

    // New properties for subject assignment
    public Collection $subjects;
    public $selected_subjects = [];
    public $selected_semester_id;
    public $max_subjects = 8;
    public $min_subjects = 1;
    public $current_subject = [];
    public $subjectSearch = '';
    public $activeTab = 'profile';

    // Add this property
    public $currentSemester;

    // Update your mount() method
    public function mount($student_id)
    {
        $student = Student::with('user')->findOrFail($student_id);

        $this->student_id = $student->student_id;
        $this->matric_number = $student->matric_number;
        $this->courses_id = $student->courses_id;
        $this->users_id = $student->users_id;

        // Get user data from relationship
        $this->full_name = $student->user->name;
        $this->email = $student->user->email;

        // Load data for dropdowns
        $this->courses = Course::select('courses_id', 'courses_name')->get();
        $this->subjects = Subject::select('subject_id', 'subject_name', 'subject_code')->get();

        // Get ONLY the current active semester
        $this->currentSemester = Semester::where('status', 'Y')->first();
        $this->selected_semester_id = $this->currentSemester ? $this->currentSemester->semester_id : null;

        // Load current enrollments
        $this->LoadSubjectEnrollment();

        // Load subjects for current semester
        if ($this->selected_semester_id) {
            $subjects = Subject_Enrollment::where('student_id', $this->student_id)
                ->where('semester_id', $this->selected_semester_id)
                ->pluck('subject_id')
                ->toArray();

            $this->selected_subjects = $subjects;
        }
    }

    public function LoadSubjectEnrollment()
    {
        $this->current_subject = Subject_Enrollment::where('student_id', $this->student_id)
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
            $subjects = Subject_Enrollment::where('student_id', $this->student_id)
                ->where('semester_id', $this->selected_semester_id)
                ->pluck('subject_id')
                ->toArray();

            $this->selected_subjects = $subjects;

            Log::info('Loaded subjects for semester', [
                'semester' => $this->selected_semester_id,
                'subjects' => $subjects
            ]);
        }
        $this->LoadSubjectEnrollment();
    }


    public function switchTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function update()
    {
        $this->validate([
            'full_name' => 'required|string',
            'matric_number' => 'required|string',
            'email' => 'required|email',
            'courses_id' => 'required|int',
        ]);

        // Update student table
        $student = Student::findOrFail($this->student_id);
        $student->update([
            'matric_number' => $this->matric_number,
            'courses_id' => $this->courses_id,
        ]);

        // Update user table through relationship
        $student->user->update([
            'name' => $this->full_name,
            'email' => $this->email,
        ]);

        Toaster::success('Student Updated Successfully!');
        return redirect()->route('admin.student.studentlist');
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
            'selected_subjects.min' => "Student must be assigned at least {$this->min_subjects} subject(s)",
            'selected_subjects.max' => "Student cannot be assigned more than {$this->max_subjects} subjects"
        ]);

        Log::info('Validation passed!');

        try {
            // Remove existing assignments for this semester
            Subject_Enrollment::where('student_id', $this->student_id)
                ->where('semester_id', $this->selected_semester_id)
                ->delete();

            // Create new assignments
            foreach ($this->selected_subjects as $subject_id) {
                $result = Subject_Enrollment::create([
                    'student_id' => $this->student_id,
                    'subject_id' => $subject_id,
                    'semester_id' => $this->selected_semester_id
                ]);

                // Debug: Check if creation was successful
                Log::info('Created assignment', ['assignment_id' => $result->id]);
            }

            $this->LoadSubjectEnrollment();
            Toaster::success('Subject assignments updated successfully!');
        } catch (\Exception $e) {
            Log::error('Assignment error: ' . $e->getMessage());
            Toaster::error('Failed to update subject assignments: ' . $e->getMessage());
        }
    }

    public function removeAssignment($assignment_id)
    {
        try {
            Subject_Enrollment::findOrFail($assignment_id)->delete();
            $this->LoadSubjectEnrollment();
            Toaster::success('Assignment removed successfully!');
        } catch (\Exception $e) {
            Toaster::error('Failed to remove assignment: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.admin.student.editstudent');
    }
}
