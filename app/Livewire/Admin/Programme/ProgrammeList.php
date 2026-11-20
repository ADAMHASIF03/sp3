<?php

namespace App\Livewire\Admin\Programme;

use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Programme page: header only. The list is ProgrammeTable
 * (PowerGrid), which now owns search, the faculty / type / level filters and
 * sorting that this component used to build by hand.
 */
#[Title('Admin | Programme')]
class ProgrammeList extends Component
{
    public function render()
    {
        return view('livewire.admin.programme.programme-list');
    }
}
