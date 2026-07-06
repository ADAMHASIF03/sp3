<?php

namespace App\Livewire\Admin\Faculty;

use App\Models\Faculty;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Admin | Faculty ')]


class EditFaculty extends Component
{

    public $faculty_id;
    public $faculty_name;
    public $faculty_code;

     public function mount($faculty_id)
    {
        $faculty = Faculty::findOrFail($faculty_id);
        $this->faculty_id = $faculty->faculty_id;
        $this->faculty_name = $faculty->faculty_name;
        $this->faculty_code = $faculty->faculty_code;

    }

    public function update()
    {
        $this->validate([
            'faculty_name'=> 'required|string',
            'faculty_code'=> 'required|string',

        ]);

        $faculty = Faculty::findOrFail($this->faculty_id);
        $faculty->update([
            'faculty_name'=> $this->faculty_name,
            'faculty_code'=> $this->faculty_code,

        ]);

        // Optionally, redirect or show success message
        Toaster::success(' faculty Updated Successfully ! ');
        return redirect()->route('admin.Faculty.Facultylist');
        dd ($faculty);
    }

    public function render()
    {
        return view('livewire.admin.faculty.edit-faculty');
    }
}
