<?php

namespace App\Livewire\Admin\Clic;

use App\Jobs\ApplyClicEnrolment;
use App\Jobs\ApplyClicReference;
use App\Jobs\PreviewClicFetch;
use App\Models\ClicFetchRun;
use App\Support\Clic\ClicReader;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Flux\Flux;
use Throwable;

/**
 * Admin → Data Import → Fetch from CLiC.
 *
 * The admin picks one of CLiC's open session codes and clicks Preview. A
 * queued job (PreviewClicFetch) compares CLiC with SP3 and stores a report
 * on a clic_fetch_runs row; this page polls that row until it is done.
 *
 * Preview covers sections 1–9. "Apply reference data" (group 1) and
 * "Apply students & enrolment" (group 2: students, sign-in, enrolment,
 * lecturers, lecturer pool) both work.
 *
 * Security (CLAUDE.md): the route is admin-only and AdminMiddleware is a
 * persistent Livewire middleware, so every action below is re-checked on
 * POST /livewire/update. sessionCode is the only client-writable input and
 * must be one of the codes CLiC itself offers; runId is #[Locked].
 */
#[Title('Admin | Fetch from CLiC')]
class ClicFetch extends Component
{
    private const SESSIONS_CACHE_KEY = 'clic:active-sessions';

    public string $sessionCode = '';

    /** The run being shown. Set by the server only. */
    #[Locked]
    public ?int $runId = null;

    /**
     * "I've checked these numbers" — needed only when the preview crossed a
     * safety limit (ApplyGuard). Client-writable on purpose: it selects
     * nothing, and who ticked it is recorded on the run.
     */
    public bool $confirmLimits = false;

    public function mount(): void
    {
        $this->runId = ClicFetchRun::query()->latest('id')->value('id');
    }

    /**
     * CLiC's open sessions, cached for 5 minutes so the page doesn't hit
     * CLiC on every poll.
     *
     * @return array{configured: bool, sessions: list<array{code: string, name: string}>, error: ?string}
     */
    #[Computed]
    public function clic(): array
    {
        if (! ClicReader::isConfigured()) {
            return ['configured' => false, 'sessions' => [], 'error' => null];
        }

        try {
            $sessions = Cache::remember(
                self::SESSIONS_CACHE_KEY,
                now()->addMinutes(5),
                fn () => ClicReader::fromConfig()->activeSessions(),
            );

            return ['configured' => true, 'sessions' => $sessions, 'error' => null];
        } catch (Throwable $e) {
            report($e);

            return [
                'configured' => true,
                'sessions'   => [],
                'error'      => 'Cannot reach CLiC right now. Check the CLIC_DB_* settings and that this server can reach the CLiC database.',
            ];
        }
    }

    #[Computed]
    public function run(): ?ClicFetchRun
    {
        return $this->runId ? ClicFetchRun::with('user:id,name')->find($this->runId) : null;
    }

    /** Last 10 runs, without their (large) report column. */
    #[Computed]
    public function recentRuns()
    {
        return ClicFetchRun::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(10)
            ->get(['id', 'session_code', 'status', 'users_id', 'created_at', 'finished_at']);
    }

    public function preview(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $codes = array_column($this->clic['sessions'], 'code');

        $this->validate(
            ['sessionCode' => ['required', 'string', Rule::in($codes)]],
            ['sessionCode.in' => 'Pick one of the sessions CLiC has open.'],
        );

        // Lock so two admins (or a double click) can't start two runs at once.
        $run = Cache::lock('clic-fetch:start', 10)->get(function () {
            if (ClicFetchRun::busy()->exists()) {
                return null;
            }

            return ClicFetchRun::create([
                'session_code' => $this->sessionCode,
                'status'       => ClicFetchRun::STATUS_QUEUED,
                'users_id'     => auth()->id(),
            ]);
        });

        if (! $run instanceof ClicFetchRun) {
            Flux::toast(variant: 'warning', text: 'A CLiC fetch is already running. Wait for it to finish.');

            return;
        }

        $this->runId         = $run->id;
        $this->confirmLimits = false;

        try {
            PreviewClicFetch::dispatch($run->id);
        } catch (Throwable $e) {
            // Only reached with QUEUE_CONNECTION=sync (local): the job ran
            // inline, failed() has already marked the run, the page shows it.
            report($e);
        }

        unset($this->run, $this->recentRuns);
    }

    /**
     * Group 1: faculty, programme, course, course ↔ programme.
     * Applies the run on screen; the job refuses if CLiC changed since.
     */
    public function applyReference(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $queued = Cache::lock('clic-fetch:start', 10)->get(function () {
            $run = $this->runId ? ClicFetchRun::find($this->runId) : null;

            if ($run === null || ! $run->canApplyReference()) {
                return false;
            }

            if (ClicFetchRun::busy()->exists()) {
                return null;
            }

            $run->update(['reference_status' => ClicFetchRun::APPLY_QUEUED, 'reference_error' => null]);

            return true;
        });

        if ($queued === null) {
            Flux::toast(variant: 'warning', text: 'A CLiC fetch is already running. Wait for it to finish.');

            return;
        }

        if ($queued === false) {
            Flux::toast(variant: 'warning', text: 'This run has nothing to apply, or was already applied.');

            return;
        }

        try {
            ApplyClicReference::dispatch($this->runId);
        } catch (Throwable $e) {
            // QUEUE_CONNECTION=sync only: failed() already marked the run.
            report($e);
        }

        unset($this->run, $this->recentRuns);
    }

    /**
     * Group 2: students, sign-in on/off, enrolment. Needs group 1 in SP3.
     * The job carries out only the removals / sign-outs this preview showed,
     * and a preview that crossed a safety limit needs $confirmLimits.
     */
    public function applyEnrolment(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $queued = Cache::lock('clic-fetch:start', 10)->get(function () {
            $run = $this->runId ? ClicFetchRun::find($this->runId) : null;

            if ($run === null || ! $run->canApplyEnrolment()) {
                return false;
            }

            $needsConfirm = $run->limitBreaches() !== [];

            if ($needsConfirm && ! $this->confirmLimits) {
                return 'confirm';
            }

            if (ClicFetchRun::busy()->exists()) {
                return null;
            }

            $run->update([
                'enrolment_status'       => ClicFetchRun::APPLY_QUEUED,
                'enrolment_error'        => null,
                'enrolment_confirmed_by' => $needsConfirm ? auth()->id() : null,
                'enrolment_confirmed_at' => $needsConfirm ? now() : null,
            ]);

            return true;
        });

        if ($queued === 'confirm') {
            Flux::toast(variant: 'warning', text: 'This preview crossed a safety limit. Tick the box to confirm you checked the numbers.');

            return;
        }

        if ($queued === null) {
            Flux::toast(variant: 'warning', text: 'A CLiC fetch is already running. Wait for it to finish.');

            return;
        }

        if ($queued === false) {
            Flux::toast(variant: 'warning', text: 'Apply reference data first, or this run has nothing to apply.');

            return;
        }

        try {
            ApplyClicEnrolment::dispatch($this->runId);
        } catch (Throwable $e) {
            // QUEUE_CONNECTION=sync only: failed() already marked the run.
            report($e);
        }

        unset($this->run, $this->recentRuns);
    }

    public function showRun(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if (ClicFetchRun::whereKey($id)->exists()) {
            $this->runId         = $id;
            $this->confirmLimits = false;
            unset($this->run);
        }
    }

    /** Re-read CLiC's session list now instead of waiting for the cache. */
    public function refreshSessions(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        Cache::forget(self::SESSIONS_CACHE_KEY);
        unset($this->clic);
    }

    public function render()
    {
        return view('livewire.admin.clic.clic-fetch');
    }
}
