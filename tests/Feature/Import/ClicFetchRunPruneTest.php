<?php

use App\Models\ClicFetchRun;
use Illuminate\Support\Facades\DB;

/*
| Old "Fetch from CLiC" runs are cleared daily by model:prune.
| Defaults: never-applied runs after 30 days, every run after 730 days.
*/

function runAged(int $days, array $fields = []): int
{
    $run = ClicFetchRun::create($fields + ['session_code' => '262', 'status' => ClicFetchRun::STATUS_PREVIEWED]);

    DB::table('clic_fetch_runs')->where('id', $run->id)->update(['created_at' => now()->subDays($days)]);

    return $run->id;
}

it('clears old runs that never applied anything and keeps the audit trail', function () {
    $recentPreview  = runAged(5);
    $oldPreview     = runAged(31);
    $oldFailed      = runAged(31, ['status' => ClicFetchRun::STATUS_FAILED]);
    $oldRefApplied  = runAged(400, ['reference_status' => ClicFetchRun::APPLY_DONE]);
    $oldEnrApplied  = runAged(400, ['enrolment_status' => ClicFetchRun::APPLY_DONE, 'reference_status' => ClicFetchRun::APPLY_FAILED]);
    $veryOldApplied = runAged(731, ['reference_status' => ClicFetchRun::APPLY_DONE, 'enrolment_status' => ClicFetchRun::APPLY_DONE]);

    $this->artisan('model:prune', ['--model' => [ClicFetchRun::class]])->assertSuccessful();

    expect(ClicFetchRun::pluck('id')->sort()->values()->all())
        ->toBe([$recentPreview, $oldRefApplied, $oldEnrApplied]);
});

it('follows the retention days in config', function () {
    config(['evaluation.clic_run_retention_days' => ['unapplied' => 3, 'applied' => 10]]);

    $kept    = runAged(2);
    runAged(4);
    runAged(11, ['reference_status' => ClicFetchRun::APPLY_DONE]);

    $this->artisan('model:prune', ['--model' => [ClicFetchRun::class]])->assertSuccessful();

    expect(ClicFetchRun::pluck('id')->all())->toBe([$kept]);
});
