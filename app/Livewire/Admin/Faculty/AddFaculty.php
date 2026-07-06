<?php

namespace App\Livewire\Admin\Faculty;

use App\Models\Faculty;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Faculty ')]

class AddFaculty extends Component
{


    public $faculty_name;
    public $faculty_code;

    public function save()
    {

    // we bundle all the public variable in array call validate
    // we also can put a certain condition here for the input
    $this -> validate([
        'faculty_name'=> 'required|string',
        'faculty_code'=> 'required|string',
        ]);

    // we bundle all the public variable in array create
    // and this array will send the variable to subject model . which is model = table subject
    Faculty::create([
        'faculty_name'=>$this -> faculty_name,
        'faculty_code'=> $this -> faculty_code
        ]);


    $this -> reset();                                       // Reset form fields after saving
    Toaster::success(' New Faculty Added ');                // show Message box That say " New Subject added "
    return redirect()->route('admin.Faculty.Facultylist');  // Redirect to subject list

    }

    public function render()
    {
        return view('livewire.admin.faculty.add-faculty');
    }
}
