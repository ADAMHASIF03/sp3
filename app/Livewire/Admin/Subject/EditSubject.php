<?php

namespace App\Livewire\Admin\Subject;

use App\Models\Course;
use App\Models\Subject;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Subject')]

class EditSubject extends Component
{

    public $subject_id;
    public $subject_name;
    public $subject_code;

    public $courses_id;
    public $courses;

    public function mount($subject_id)
    {
        $subject = Subject::findOrFail($subject_id);
        $this->subject_id = $subject->subject_id;
        $this->subject_name = $subject->subject_name;
        $this->subject_code = $subject->subject_code;
        $this->courses_id = $subject->courses_id;

        $this->courses = Course::select('courses_id', 'courses_name')->get();
    }

    public function update()
    {
        $this->validate([
            'subject_name'=> 'required|string',
            'subject_code'=> 'required|string',
            'courses_id'=> 'required|integer',
        ]);

        $subject = Subject::findOrFail($this->subject_id);
        $subject->update([
            'subject_name'=> $this->subject_name,
            'subject_code'=> $this->subject_code,
            'courses_id'=> $this->courses_id,
        ]);

        // Optionally, redirect or show success message
        Toaster::success(' Subject Updated Successfully ! ');
        return redirect()->route('admin.subject.Subjectlist');
    }

    public function render()
    {
        return view('livewire.admin.subject.editsubject');
    }
}
