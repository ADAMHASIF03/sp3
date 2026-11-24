<?php

namespace App\Livewire\Auth;

use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use App\Support\LoginCodeService;
use App\Support\LoginCodeStatus;
use App\Support\StaffNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Sign in with matric number, staff number or university email.
 *
 * Four steps:
 *   identify      → find the account
 *   password      → it already has a password; sign in
 *   verify        → 6-digit code from email (first login, or forgotten password)
 *   set-password  → choose a password, then straight in
 *
 * Date of birth is gone. It never worked for lecturers (upstream has no DOB
 * for them) and it broke for passport holders, whose IC-derived DOB is wrong.
 * The emailed code proves control of the mailbox instead, which is a stronger
 * check and one we can actually apply to everybody.
 *
 * Every field that decides what the component is ALLOWED to do is #[Locked],
 * so a crafted /livewire/update cannot move itself to 'set-password' or point
 * at another user's id.
 */
#[Layout('components.layouts.auth')]
class Login extends Component
{
    /** Per-account failures allowed before lockout, and for how long. */
    private const ACCOUNT_MAX   = 5;
    private const ACCOUNT_DECAY = 900;      // 15 minutes

    /**
     * Per-IP cap. Deliberately high: the whole campus can sit behind one NAT
     * address, so a tight per-IP limit locks out real students during
     * evaluation week. This is a blunt stop on scripted abuse, not the real
     * defence — ACCOUNT_MAX is. Only FAILURES are counted, never successes.
     */
    private const IP_MAX   = 300;
    private const IP_DECAY = 900;

    #[Locked] public string $step = 'identify';    // identify | password | verify | set-password

    #[Locked] public ?int $resolvedUserId = null;

    /** Shown on the code screen so the user knows which mailbox to open. */
    #[Locked] public ?string $maskedEmail = null;

    /** Why a code was sent: activate (first login) or reset (forgot password). */
    #[Locked] public string $intent = LoginCodeService::PURPOSE_ACTIVATE;

    /** Set only by verifyCode(). setPassword() refuses to run without it. */
    #[Locked] public bool $codeVerified = false;

    /** Seconds until the resend button unlocks — display only. */
    #[Locked] public int $resendIn = 0;

    /** Non-error feedback, e.g. "we sent a code". */
    #[Locked] public string $notice = '';

    public string $identifier = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $code = '';
    public bool $remember = false;

    /* ------------------------------------------------------------ step 1 */

    public function identify(): void
    {
        $this->validate(
            ['identifier' => 'required|string|max:100'],
            [],
            ['identifier' => __('identifier')],
        );

        $this->ensureIsNotRateLimited();

        $id = trim($this->identifier);

        $user = Student::where('matric_number', $id)->first()?->user
             ?? Lecturer::where('staff_number', StaffNumber::normalize($id))->first()?->user
             ?? User::where('email', Str::lower($id))->first();

        if (! $user) {
            $this->hitRateLimiter();

            throw ValidationException::withMessages([
                'identifier' => __('We could not find an account with that number.'),
            ]);
        }

        if ($user->isDeactivated()) {
            // No code is sent and no step is unlocked for a switched-off account.
            $this->hitRateLimiter();

            throw ValidationException::withMessages([
                'identifier' => __('This account is no longer active. Contact the SP3 administrator if you think this is a mistake.'),
            ]);
        }

        $this->resolvedUserId = $user->id;
        $this->maskedEmail    = LoginCodeService::maskEmail($user->email);
        $this->notice         = '';

        if (filled($user->password)) {
            $this->step = 'password';

            return;
        }

        // No password yet — this is a first login, so go straight to a code.
        $this->sendCode($user, LoginCodeService::PURPOSE_ACTIVATE);
    }

    /* ----------------------------------------------------------- step 2a */

    public function login(): void
    {
        abort_unless($this->step === 'password' && $this->resolvedUserId !== null, 403);

        $this->validate(['password' => 'required|string']);
        $this->ensureIsNotRateLimited();

        // Deactivated between "identify" and here → 403 (resolvedUser()).
        $this->resolvedUser();

        if (! Auth::attempt(['id' => $this->resolvedUserId, 'password' => $this->password], $this->remember)) {
            $this->hitRateLimiter();

            throw ValidationException::withMessages([
                'password' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->accountKey());
        Session::regenerate();

        $this->redirectToDashboard();
    }

    /** "Forgot your password?" — same code screen, different intent. */
    public function forgotPassword(): void
    {
        abort_unless($this->step === 'password' && $this->resolvedUserId !== null, 403);

        $user = $this->resolvedUser();

        $this->reset('password', 'password_confirmation');

        $this->sendCode($user, LoginCodeService::PURPOSE_RESET);
    }

    /* ----------------------------------------------------------- step 2b */

    public function resendCode(): void
    {
        abort_unless($this->step === 'verify' && $this->resolvedUserId !== null, 403);

        $this->sendCode($this->resolvedUser(), $this->intent);
    }

    public function verifyCode(): void
    {
        abort_unless($this->step === 'verify' && $this->resolvedUserId !== null, 403);

        $this->validate(
            ['code' => 'required|string|max:20'],
            ['code.required' => __('Enter the 6-digit code from your email.')],
        );

        $this->ensureIsNotRateLimited();

        $status = app(LoginCodeService::class)->verify(
            $this->resolvedUser(),
            $this->intent,
            $this->code,
        );

        if (! $status->ok()) {
            $this->hitRateLimiter();
            $this->reset('code');

            throw ValidationException::withMessages(['code' => $status->message()]);
        }

        RateLimiter::clear($this->accountKey());

        $this->codeVerified = true;
        $this->step         = 'set-password';
        $this->notice       = '';
    }

    /* ------------------------------------------------------------ step 3 */

    public function setPassword(): void
    {
        // codeVerified is the whole authorization for this step. It is #[Locked]
        // and set nowhere but verifyCode().
        abort_unless(
            $this->step === 'set-password' && $this->codeVerified && $this->resolvedUserId !== null,
            403
        );

        $this->validate([
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = $this->resolvedUser();

        $user->password = $this->password;      // the 'hashed' cast bcrypts it
        $user->save();

        // Anything still sitting in their inbox is now dead.
        app(LoginCodeService::class)->revokeAll($user);

        RateLimiter::clear($this->accountKey());

        Auth::login($user, $this->remember);
        Session::regenerate();

        $this->redirectToDashboard();
    }

    /* ------------------------------------------------------------- misc */

    public function back(): void
    {
        $this->reset([
            'password', 'password_confirmation', 'code',
            'resolvedUserId', 'maskedEmail', 'codeVerified', 'notice', 'resendIn',
        ]);

        $this->intent = LoginCodeService::PURPOSE_ACTIVATE;
        $this->step   = 'identify';

        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.auth.login');
    }

    /* ---------------------------------------------------------- internals */

    /**
     * Issue and email a code, then move to the verify step.
     *
     * A throttled request still lands on the verify step — the user almost
     * certainly has a working code already, and bouncing them back to step 1
     * would lose it.
     */
    protected function sendCode(User $user, string $purpose): void
    {
        $issue = app(LoginCodeService::class)->issueAndSend($user, $purpose, request()->ip());

        if ($issue->status === LoginCodeStatus::NoEmail) {
            throw ValidationException::withMessages([
                'identifier' => __('There is no email address on your account, so we cannot send a verification code. Please contact the system administrator.'),
            ]);
        }

        $this->intent       = $purpose;
        $this->codeVerified = false;
        $this->step         = 'verify';
        $this->reset('code');

        $this->resendIn = $issue->throttled()
            ? $issue->retryAfter
            : LoginCodeService::RESEND_COOLDOWN_SECONDS;

        $this->notice = $issue->ok()
            ? __('We sent a 6-digit code to :email. It expires in :minutes minutes.', [
                'email'   => $this->maskedEmail,
                'minutes' => LoginCodeService::TTL_MINUTES,
            ])
            : $issue->message();
    }

    /**
     * The account this component is working on. 403 if it vanished or was
     * switched off mid-flow.
     *
     * Every step after identify() resolves the account through here — login(),
     * forgotPassword(), resendCode(), verifyCode(), setPassword() — so the
     * deactivation check belongs here rather than repeated in each of them.
     *
     * identify() raises a friendly validation message instead, because there
     * the account was already off when the user arrived. By this point it was
     * live when the flow started, so being switched off mid-flow is an abort
     * rather than something to explain on the form.
     */
    protected function resolvedUser(): User
    {
        $user = User::find($this->resolvedUserId);

        abort_unless($user && ! $user->isDeactivated(), 403);

        return $user;
    }

    protected function redirectToDashboard(): void
    {
        $route = match (Auth::user()?->role) {
            'Admin'    => 'admin.dashboard',
            'Lecturer' => 'lecturer.dashboard',
            'Student'  => 'student.dashboard',
            default    => 'home',
        };

        $this->redirect(route($route), navigate: true);
    }

    /* -------------------------------------------------------- throttling */

    /**
     * Per-account, WITHOUT the IP. The old key mixed in request()->ip(), which
     * meant an attacker rotating addresses got a fresh budget of 5 guesses per
     * address against the same account. Now the account itself is the bucket.
     */
    protected function accountKey(): string
    {
        $bucket = $this->resolvedUserId !== null
            ? 'uid:' . $this->resolvedUserId
            : 'id:' . Str::transliterate(Str::lower(trim($this->identifier)));

        return 'login|' . $bucket;
    }

    protected function ipKey(): string
    {
        return 'login-ip|' . request()->ip();
    }

    /** Charge a failure to both buckets. Successes cost nothing. */
    protected function hitRateLimiter(): void
    {
        RateLimiter::hit($this->accountKey(), self::ACCOUNT_DECAY);
        RateLimiter::hit($this->ipKey(), self::IP_DECAY);
    }

    protected function ensureIsNotRateLimited(): void
    {
        $account = RateLimiter::tooManyAttempts($this->accountKey(), self::ACCOUNT_MAX);
        $ip      = RateLimiter::tooManyAttempts($this->ipKey(), self::IP_MAX);

        if (! $account && ! $ip) {
            return;
        }

        event(new Lockout(request()));

        $seconds = max(
            $account ? RateLimiter::availableIn($this->accountKey()) : 0,
            $ip      ? RateLimiter::availableIn($this->ipKey()) : 0,
        );

        // Put the message on the field the current screen actually renders,
        // otherwise the user gets a silent no-op.
        $field = match ($this->step) {
            'password' => 'password',
            'verify'   => 'code',
            default    => 'identifier',
        };

        throw ValidationException::withMessages([
            $field => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }
}
