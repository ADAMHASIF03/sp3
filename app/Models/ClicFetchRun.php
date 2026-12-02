<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One "Fetch from CLiC" run: a preview, then (optionally) its applies.
 *
 * Written only by the server (the Livewire page creates it, the jobs fill
 * it) — no field comes from the browser except session_code, which is
 * validated against CLiC's own list first.
 *
 * Old runs are pruned daily (routes/console.php → model:prune): runs that
 * never applied anything after clic_run_retention_days.unapplied days,
 * every run after clic_run_retention_days.applied days.
 */
class ClicFetchRun extends Model
{
    use Prunable;

    // Preview
    public const STATUS_QUEUED    = 'queued';
    public const STATUS_RUNNING   = 'running';
    public const STATUS_PREVIEWED = 'previewed';
    public const STATUS_FAILED    = 'failed';

    /** A preview in one of these states blocks anything else from starting. */
    public const ACTIVE = [self::STATUS_QUEUED, self::STATUS_RUNNING];

    // Apply reference data (sections 1, 2, 4, 5)
    public const APPLY_QUEUED  = 'queued';
    public const APPLY_RUNNING = 'running';
    public const APPLY_DONE    = 'applied';
    public const APPLY_FAILED  = 'failed';

    public const APPLY_ACTIVE = [self::APPLY_QUEUED, self::APPLY_RUNNING];

    /**
     * Display order of report sections (the spec's numbering). Needed
     * because MySQL's JSON type re-sorts object keys when storing; MariaDB
     * keeps them, but the page must not depend on which one runs.
     */
    public const SECTION_ORDER = [
        'faculty', 'programme', 'academic_session', 'course', 'course_programme', 'student', 'account', 'enrolment',
        'lecturer', 'lecturer_account', 'pool',
    ];

    /** Report sections that "Apply reference data" writes. */
    public const REFERENCE_SECTIONS = ['faculty', 'programme', 'academic_session', 'course', 'course_programme'];

    /** Report sections that "Apply students & enrolment" writes. */
    public const ENROLMENT_SECTIONS = ['student', 'account', 'enrolment', 'lecturer', 'lecturer_account', 'pool'];

    protected $table = 'clic_fetch_runs';

    protected $fillable = [
        'session_code',
        'status',
        'users_id',
        'report',
        'error',
        'started_at',
        'finished_at',
        'reference_status',
        'reference_result',
        'reference_error',
        'reference_applied_at',
        'enrolment_status',
        'enrolment_result',
        'enrolment_error',
        'enrolment_applied_at',
        'enrolment_confirmed_by',
        'enrolment_confirmed_at',
    ];

    protected $casts = [
        'report'               => 'array',
        'reference_result'     => 'array',
        'started_at'           => 'datetime',
        'finished_at'          => 'datetime',
        'reference_applied_at' => 'datetime',
        'enrolment_result'     => 'array',
        'enrolment_applied_at' => 'datetime',
        'enrolment_confirmed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id', 'id');
    }

    /**
     * The report's sections in SECTION_ORDER; any unknown key goes last.
     *
     * @return array<string, array<string, mixed>>
     */
    public function orderedSections(): array
    {
        $sections = $this->report['sections'] ?? [];
        $ordered  = [];

        foreach (self::SECTION_ORDER as $key) {
            if (isset($sections[$key])) {
                $ordered[$key] = $sections[$key];
                unset($sections[$key]);
            }
        }

        return $ordered + $sections;
    }

    /** Something on this run is queued or running (the page polls). */
    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true)
            || in_array($this->reference_status, self::APPLY_ACTIVE, true)
            || in_array($this->enrolment_status, self::APPLY_ACTIVE, true);
    }

    /** Runs with a preview or an apply queued / running. Only one at a time. */
    public function scopeBusy(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', self::ACTIVE)
                ->orWhereIn('reference_status', self::APPLY_ACTIVE)
                ->orWhereIn('enrolment_status', self::APPLY_ACTIVE);
        });
    }

    /**
     * Previewed reference sections that would change SP3 (new or updated).
     * Zero means "Apply reference data" has nothing to do.
     */
    public function referenceChanges(): int
    {
        $total = 0;

        foreach (self::REFERENCE_SECTIONS as $key) {
            $section = $this->report['sections'][$key] ?? null;
            $total  += (int) ($section['new'] ?? 0) + (int) ($section['updated'] ?? 0);
        }

        return $total;
    }

    /**
     * Reference data is in SP3 for this run: applied here, or the preview
     * found nothing to change. "Apply students & enrolment" needs this.
     */
    public function referenceReady(): bool
    {
        return $this->status === self::STATUS_PREVIEWED
            && ($this->reference_status === self::APPLY_DONE || $this->referenceChanges() === 0);
    }

    /** Previewed students / sign-in / enrolment changes (new, updated, removed). */
    public function enrolmentChanges(): int
    {
        $total = 0;

        foreach (self::ENROLMENT_SECTIONS as $key) {
            $section = $this->report['sections'][$key] ?? null;
            $total  += (int) ($section['new'] ?? 0) + (int) ($section['updated'] ?? 0) + (int) ($section['removed'] ?? 0);
        }

        return $total;
    }

    /**
     * The preview stored the removals / sign-outs it showed (ApplyGuard).
     * Runs previewed before 12 Nov 2026 have none and must be previewed again.
     */
    public function hasApprovalList(): bool
    {
        return isset($this->report['guard']['approved']) && is_array($this->report['guard']['approved']);
    }

    /**
     * Safety limits this preview crossed, kind => message. Applying needs
     * an admin to confirm them on the page.
     *
     * @return array<string, string>
     */
    public function limitBreaches(): array
    {
        $breaches = $this->report['guard']['breaches'] ?? [];

        return is_array($breaches) ? $breaches : [];
    }

    /** Group 2 can run: reference data is in SP3 and there is something to do. */
    public function canApplyEnrolment(): bool
    {
        return $this->referenceReady()
            && $this->hasApprovalList()
            && $this->enrolmentChanges() > 0
            && ! in_array($this->enrolment_status, [...self::APPLY_ACTIVE, self::APPLY_DONE], true)
            && ! in_array($this->reference_status, self::APPLY_ACTIVE, true);
    }

    public function canApplyReference(): bool
    {
        return $this->status === self::STATUS_PREVIEWED
            && $this->referenceChanges() > 0
            && ! in_array($this->reference_status, [...self::APPLY_ACTIVE, self::APPLY_DONE], true);
    }

    /**
     * Runs to delete (model:prune). Applied runs are the audit trail of who
     * wrote what into SP3, so they are kept much longer than previews that
     * were never applied. A run still marked queued / running after the
     * short window is a stuck job and is cleared too, so it stops blocking
     * new fetches.
     */
    public function prunable(): Builder
    {
        $days = (array) config('evaluation.clic_run_retention_days', []);

        $unappliedBefore = now()->subDays((int) ($days['unapplied'] ?? 30));
        $appliedBefore   = now()->subDays((int) ($days['applied'] ?? 730));

        return static::query()->where(function (Builder $q) use ($unappliedBefore, $appliedBefore) {
            $q->where('created_at', '<', $appliedBefore)
                ->orWhere(function (Builder $q) use ($unappliedBefore) {
                    $q->where('created_at', '<', $unappliedBefore)
                        ->where(fn (Builder $q) => $q->whereNull('reference_status')->orWhere('reference_status', '<>', self::APPLY_DONE))
                        ->where(fn (Builder $q) => $q->whereNull('enrolment_status')->orWhere('enrolment_status', '<>', self::APPLY_DONE));
                });
        });
    }
}
