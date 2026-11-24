<?php

namespace App\Livewire\Lecturer;

use App\Models\AcademicSession;
use App\Models\Lecturer;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "My Teaching Assignments" page: header only. The list itself is
 * TeachingAssignmentTable (PowerGrid), which scopes every query to the
 * logged-in lecturer.
 */
#[Title('Lecturer | SubjectList ')]
class TeachingAssignment extends Component
{
    public function render()
    {
        return view('livewire.lecturer.teaching-assignment', [
            'lecturer'       => Lecturer::with('user')->where('users_id', Auth::id())->firstOrFail(),
            // Eager-loaded: the header shows each session's programme type.
            'activeSessions' => AcademicSession::current()
                ->with('programmeType')
                ->orderBy('term')
                ->get(),
        ]);
    }
}
