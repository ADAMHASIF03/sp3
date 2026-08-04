<?php

namespace App\Livewire\Auth;

use App\Models\Student;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.auth')]
class Login extends Component
{
    public string $step = 'identify';   // identify | password | activate

    public string $identifier = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $remember = false;

    public ?string $resolvedName = null;   // shown on step 2/3 so they know it found them
    public ?int $resolvedUserId = null;

    /** Step 1 — find the user, decide which form comes next. */
    public function identify(): void
    {
        $this->validate(['identifier' => 'required|string']);
        $this->ensureIsNotRateLimited();

        $id = trim($this->identifier);

        $user = Student::where('matric_number', $id)->first()?->user
             ?? Lecturer::where('staff_number', $id)->first()?->user
             ?? User::where('email', $id)->first();

        if (! $user) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'identifier' => __('We could not find an account with that number.'),
            ]);
        }

        $this->resolvedUserId = $user->id;
        $this->resolvedName = $user->name;
        $this->step = ($user->password === null || $user->password === '') ? 'activate' : 'password';
    }

    /** Step 2a — existing account, log in. */
    public function login(): void
    {
        $this->validate(['password' => 'required|string']);
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(['id' => $this->resolvedUserId, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'password' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();
        $this->redirectToDashboard();
    }

    /** Step 2b — no password yet, set one and log in. */
    public function activate(): void
    {
        $this->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::findOrFail($this->resolvedUserId);

        if ($user->password !== null) {
            // Someone already activated between step 1 and now.
            $this->step = 'password';
            $this->reset('password', 'password_confirmation');
            return;
        }

        $user->update(['password' => $this->password]);   // 'hashed' cast handles it

        Auth::login($user, $this->remember);
        Session::regenerate();
        $this->redirectToDashboard();
    }

    public function back(): void
    {
        $this->reset('password', 'password_confirmation', 'resolvedUserId', 'resolvedName');
        $this->step = 'identify';
    }

    private function redirectToDashboard(): void
    {
        $user = Auth::user();

        if ($user->role === 'Admin') {
            $this->redirect(route('admin.dashboard'), navigate: true);
        } elseif ($user->role === 'Lecturer') {
            $this->redirect(route('lecturer.dashboard'), navigate: true);
        } elseif ($user->role === 'Student') {
            $this->redirect(route('student.dashboard'), navigate: true);
        } else {
            $this->redirect(route('home'), navigate: true);
        }
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'identifier' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->identifier).'|'.request()->ip());
    }
}
