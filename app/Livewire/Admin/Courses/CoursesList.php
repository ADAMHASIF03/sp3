<?php

namespace App\Livewire\Admin\Courses;

use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Courses page: header only. The list is CourseTable (PowerGrid),
 * which now owns search, the faculty / programme filters, sorting and
 * pagination that this component used to build by hand.
 */
#[Title('Admin | Courses')]
class CoursesList extends Component
{
    public function render()
    {
        return view('livewire.admin.courses.courses-list');
    }
}
