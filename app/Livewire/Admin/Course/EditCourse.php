<?php

namespace App\Livewire\Admin\Course;

use App\Models\Course;
use App\Models\Faculty;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Course ')]

class EditCourse extends Component
{
    public $courses_id;
    public $courses_name;
    public $courses_code;
    public $faculty_id;
    public $facultys;

    public function mount($courses_id)
    {
        $courses = Course::findOrFail($courses_id);
        $this->courses_id = $courses->courses_id;
        $this->courses_name = $courses->courses_name;
        $this->courses_code = $courses->courses_code;
        $this->faculty_id = $courses->faculty_id;
        $this->facultys = Faculty::select('faculty_id', 'faculty_name')->get();

    }


    public function update()
    {
        $this->validate([
            'courses_name'=> 'required|string',
            'courses_code'=> 'required|string',
            'faculty_id'=> 'required|integer',
        ]);

        $courses = Course::findOrFail($this->courses_id);
        $courses->update([
            'courses_name'=> $this->courses_name,
            'courses_code'=> $this->courses_code,
            'faculty_id'=> $this->faculty_id,
        ]);


        Toaster::success(' Subject Updated Successfully ! ');
        return redirect()->route('admin.Course.Courselist');
    }



    public function render()
    {
        return view('livewire.admin.course.edit-course');
    }
}
