<?php

namespace App\Livewire\Admin\Course;

use App\Models\Course;
use App\Models\Faculty;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Course ')]

class AddCourse extends Component
{
    public $faculty_id;
    public $facultys;
    public $courses_name ="";
    public $courses_code ="";

    public function save() {

    // we bundle all the public variable in array call validate
    // we also can put a certain condition here for the input
    $this -> validate([
        'courses_name'=> 'required|string',
        'courses_code'=> 'required|string',
        'faculty_id'=> 'required|integer',
        ]);

    // we bundle all the public variable in array create
    // and this array will send the variable to subject model . which is model = table subject
    Course::create([
        'courses_name'=>$this -> courses_name,
        'courses_code'=> $this -> courses_code,
        'faculty_id'=> $this -> faculty_id ,

        ]);


    $this -> reset();                                      // Reset form fields after saving
    Toaster::success(' New Courses Added ');               // show Message box That say " New Subject added "
    return redirect()->route('admin.Course.Courselist');}  // Redirect to subject list



    public function mount(){

    $this->facultys = Faculty::select('faculty_id', 'faculty_name')->get();

    }

    public function render(){
        return view('livewire.admin.course.add-course');
    }
}
