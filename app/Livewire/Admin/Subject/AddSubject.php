<?php

namespace App\Livewire\Admin\Subject;

use App\Models\Course;
use App\Models\Subject;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Subject')]

class AddSubject extends Component
{

    public $courses_id;
    public $courses;
    public $subject_name = "";
    public $subject_code = "";


    protected $rules = [
        'subject_name' => 'required|string',
        'subject_code' => 'required|string|unique:subject,subject_code',
        'courses_id' => 'required|exists:courses,courses_id'
    ];

    protected  $messages = [
        'subject_code.unique' => 'This subject code already exists. Please use a different code.',
    ];

    public function updated($propertyName)
    {
        $this->validateOnly($propertyName);
    }

    public function save()
    {

        $this->validate();

        Subject::create([
            'subject_name' => $this->subject_name,
            'subject_code' => $this->subject_code,
            'courses_id' => $this->courses_id,

        ]);

        $this->reset();
        Toaster::success(' New Subject Added ');
        return redirect()->route('admin.subject.Subjectlist');
    }


    public function mount()
    {
        $this->courses = Course::select('courses_id', 'courses_name')->get();
    }


    public function render()
    {

        return view('livewire.admin.subject.addsubject');
    }
}
