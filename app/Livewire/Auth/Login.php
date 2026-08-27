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
use Livewire\Attributes\Locked;

#[Layout('components.layouts.auth')]
class Login extends Component
{
     #[Locked] public string $step = 'identify';    // identify | password | activate

    public string $identifier = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $date_of_birth = '';
    public bool $remember = false;

    #[Locked] public ?string $resolvedName = null;   // shown on step 2/3 so they know it found them
    #[Locked] public ?int $resolvedUserId = null;

    /** Step 1 — find the user, decide which form comes next. */
    public function identify(): void
    {
        $this->validate(['identifier' => 'required|string']);
        $this->ensureIsNotRateLimited();
        RateLimiter::hit($this->ipThrottleKey(), 900);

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
       /** Step 2b — no password yet, set one and log in. */
    public function activate(): void
    {
        // Only reachable if identify() actually put us on the activate step.
        // A crafted /livewire/update that calls activate() cold hits this.
        abort_unless($this->step === 'activate' && $this->resolvedUserId !== null, 403);

        $this->ensureIsNotRateLimited();

        $this->validate([
            'password' => 'required|string|min:8|confirmed',
            'date_of_birth' => 'required|date',
        ]);

        $user = User::find($this->resolvedUserId);

        if (! $user) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'identifier' => __('We could not find an account with that number.'),
            ]);
        }

        if ($user->password !== null && $user->password !== '') {
            // Someone already activated between step 1 and now.
            RateLimiter::hit($this->throttleKey());
            $this->step = 'password';
            $this->reset('password', 'password_confirmation');
            return;
        }

        if ($user->date_of_birth === null) {
            // No DOB on file to check against — admin needs to import it
            // before this account can be self-activated.
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'date_of_birth' => __('We could not verify your identity. Please contact your administrator.'),
            ]);
        }

        if (! $user->date_of_birth->isSameDay($this->date_of_birth)) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'date_of_birth' => __('That date of birth does not match our records.'),
            ]);
        }

        $user->password = $this->password;   // 'hashed' cast bcrypts it
        $user->save();

        RateLimiter::clear($this->throttleKey());

        Auth::login($user, $this->remember);
        Session::regenerate();
        $this->redirectToDashboard();
    }

    public function back(): void
    {
        $this->reset('password', 'password_confirmation', 'date_of_birth', 'resolvedUserId', 'resolvedName');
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

     protected function ipThrottleKey(): string
    {
        return 'login-ip|'.request()->ip();
    }

    /** Charge a failed attempt to both buckets. */
    protected function hitRateLimiter(): void
    {
        RateLimiter::hit($this->throttleKey(), 60);    // per-account: 1 min decay
        RateLimiter::hit($this->ipThrottleKey(), 900); // per-IP: 15 min decay
    }

    protected function ensureIsNotRateLimited(): void
    {
        $account = RateLimiter::tooManyAttempts($this->throttleKey(), 5);
        $ip      = RateLimiter::tooManyAttempts($this->ipThrottleKey(), 40);

        if (! $account && ! $ip) {
            return;
        }

        event(new Lockout(request()));

        $seconds = max(
            $account ? RateLimiter::availableIn($this->throttleKey()) : 0,
            $ip      ? RateLimiter::availableIn($this->ipThrottleKey()) : 0,
        );

        throw ValidationException::withMessages([
            'identifier' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(): string
    {
        $bucket = $this->resolvedUserId !== null
            ? 'uid:'.$this->resolvedUserId
            : 'id:'.Str::transliterate(Str::lower(trim($this->identifier)));

        return 'login|'.$bucket.'|'.request()->ip();
    }
}
