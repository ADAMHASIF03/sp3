<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Student;
use App\Models\User;
use Livewire\Attributes\Layout;

// NOTE: add the same layout your existing (staff) login uses, e.g.:
// #[\Livewire\Attributes\Layout('components.layouts.auth')]
#[Layout('components.layouts.auth')]
class StudentLogin extends Component
{
    public string $matric = '';
    public string $password = '';
    public string $password_confirmation = '';

    public int $step = 1;                 // 1 = enter matric, 2 = password
    public bool $needsActivation = false; // true when the account has no password yet
    public ?int $resolvedUserId = null;

    /* ---------- Step 1: look up the matric ---------- */
    public function findMatric()
    {
        $this->validate(['matric' => 'required|string'], [
            'matric.required' => 'Please enter your matric number.',
        ]);

        $matric = trim($this->matric);

        $student = Student::where('matric_number', $matric)->first();

        if (! $student || ! $student->users_id) {
            $this->addError('matric', 'No student found with this matric number. Check with your lecturer that you have been added.');
            return;
        }

        $user = User::find($student->users_id);

        if (! $user || $user->role !== 'Student') {
            $this->addError('matric', 'This account cannot log in here.');
            return;
        }

        $this->resolvedUserId  = $user->id;
        $this->needsActivation = empty($user->password);   // NULL password = not activated yet
        $this->step            = 2;
    }

    /* ---------- Step 2a: first-time password set ---------- */
    public function activate()
    {
        $user = User::find($this->resolvedUserId);

        if (! $user) {
            $this->backToMatric();
            return;
        }

        // Guard: never overwrite an already-set password through this path
        if (! empty($user->password)) {
            $this->needsActivation = false;
            $this->addError('password', 'This account is already activated. Please log in with your password.');
            return;
        }

        $this->validate([
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.confirmed' => 'The passwords do not match.',
            'password.min'       => 'Password must be at least 6 characters.',
        ]);

        // Assumes User has the 'password' => 'hashed' cast (Laravel 12 default) → auto-hashes.
        // If your User model does NOT have that cast, change to: Hash::make($this->password)
        $user->password = $this->password;
        $user->save();

        Auth::login($user);
        session()->regenerate();

        return redirect()->route('student.dashboard');
    }

    /* ---------- Step 2b: returning login ---------- */
    public function login()
    {
        $this->validate(['password' => 'required|string'], [
            'password.required' => 'Please enter your password.',
        ]);

        $user = User::find($this->resolvedUserId);

        if (! $user || ! Hash::check($this->password, $user->password)) {
            $this->addError('password', 'Incorrect password. Try again, or ask the admin to reset it for you.');
            return;
        }

        Auth::login($user);
        session()->regenerate();

        return redirect()->route('student.dashboard');
    }

    /* ---------- Back to step 1 ---------- */
    public function backToMatric()
    {
        $this->step = 1;
        $this->reset(['password', 'password_confirmation', 'needsActivation', 'resolvedUserId']);
    }

    public function render()
    {
        return view('livewire.auth.student-login');
    }
}
