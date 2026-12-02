<?php

namespace App\Jobs;

use App\Models\ClicFetchRun;
use App\Support\Clic\ApplyGuard;
use App\Support\Clic\ClicPreview;
use App\Support\Clic\StudentEnrolmentWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * "Apply students & enrolment" (group 2): students and their accounts,
 * sign-in on/off for students who left or came back, this semester's
 * enrolment (removing dropped courses with their unused choices),
 * lecturers teaching this session, sign-in on/off for lecturers CLiC marks
 * inactive / active again, and the lecturer pool.
 *
 * It recomputes from CLiC, because CLiC keeps changing during add/drop,
 * then applies the brakes in ApplyGuard:
 *   - additions and updates go in as CLiC has them now;
 *   - enrolment removals and sign-outs are limited to the ones the preview
 *     listed — new ones wait for the next preview;
 *   - a limit crossed now that the admin did not confirm on the page stops
 *     the apply before anything is written.
 */
class ApplyClicEnrolment implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Below REDIS_QUEUE_RETRY_AFTER (240 s). */
    public int $timeout = 200;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue('imports');
    }

    public function handle(): void
    {
        $run = ClicFetchRun::find($this->runId);

        if ($run === null || $run->enrolment_status !== ClicFetchRun::APPLY_QUEUED) {
            return;
        }

        $run->update(['enrolment_status' => ClicFetchRun::APPLY_RUNNING, 'enrolment_error' => null]);

        if (! $run->referenceReady()) {
            throw new RuntimeException('Apply reference data first.');
        }

        if (! $run->hasApprovalList()) {
            throw new RuntimeException('This preview was made before the safety limits existed, so nothing was applied. Run Preview again.');
        }

        $preview = ClicPreview::fromConfig();
        $fresh   = $preview->run($run->session_code);

        [$plan, $held] = ApplyGuard::restrict($preview->plan(), $run->report['guard']['approved']);

        $this->assertWithinLimits($run, $plan, $fresh['sections']);

        $written = (new StudentEnrolmentWriter())->apply($plan);

        // Shown in the result line; only when something was held back.
        if ($held['enrol_remove'] > 0) {
            $written['removals_waiting_for_next_preview'] = $held['enrol_remove'];
        }

        if ($held['deactivate'] > 0) {
            $written['sign_outs_waiting_for_next_preview'] = $held['deactivate'];
        }

        if ($held['lecturer_deactivate'] > 0) {
            $written['lecturer_sign_outs_waiting_for_next_preview'] = $held['lecturer_deactivate'];
        }

        $run->update([
            'enrolment_status'     => ClicFetchRun::APPLY_DONE,
            'enrolment_result'     => $written,
            'enrolment_applied_at' => now(),
        ]);

        Log::info('CLiC students & enrolment applied', ['run' => $run->id, 'session' => $run->session_code] + $written);
    }

    public function failed(?Throwable $e): void
    {
        ClicFetchRun::whereKey($this->runId)->update([
            'enrolment_status' => ClicFetchRun::APPLY_FAILED,
            'enrolment_error'  => Str::limit((string) $e?->getMessage(), 1000),
        ]);
    }

    /**
     * Refuses when a limit is crossed now that the admin did not confirm.
     * A confirmation covers only the kinds of warning the preview showed —
     * e.g. confirming "many removals" never covers "CLiC student count fell".
     *
     * @param array<string, list<array<string, mixed>>> $plan     restricted plan
     * @param array<string, array<string, mixed>>       $sections fresh report sections
     */
    private function assertWithinLimits(ClicFetchRun $run, array $plan, array $sections): void
    {
        $now = ApplyGuard::fromConfig()->breaches(ApplyGuard::measure($run->session_code, $plan, $sections));

        $confirmed = $run->enrolment_confirmed_at !== null ? $run->limitBreaches() : [];

        $unconfirmed = array_diff_key($now, $confirmed);

        if ($unconfirmed !== []) {
            throw new RuntimeException('Stopped before writing anything: ' . implode(' ', $unconfirmed) . ' Check CLiC, then run Preview again.');
        }
    }
}
