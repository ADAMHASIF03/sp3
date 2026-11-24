<?php

namespace App\Livewire\Admin\Faculty;

use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Faculty page: header only. The list is FacultyTable (PowerGrid).
 *
 * The old delete / confirmDelete / canDelete methods were removed: no button
 * used them, but every Livewire public method is an HTTP endpoint, so they
 * were a live way to delete faculties (and confirmDelete referenced an
 * undefined variable). Faculties come from upstream imports.
 */
#[Title('Admin | Faculty ')]
class FacultyList extends Component
{
    public function render()
    {
        return view('livewire.admin.faculty.facultylist');
    }
}
