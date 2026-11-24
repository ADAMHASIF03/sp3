<?php

use App\Models\ClicFetchRun;
use App\Models\LoginCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| Clear out spent verification codes. LoginCode::prunable() keeps a week of
| history so "did we actually send it?" can still be answered, then drops it.
|
| Needs the scheduler running in production:
|   * * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
|
*/

/*
| Same run also clears old "Fetch from CLiC" runs — see ClicFetchRun::prunable()
| and config/evaluation.php (clic_run_retention_days).
*/
Schedule::command('model:prune', ['--model' => [LoginCode::class, ClicFetchRun::class]])
    ->dailyAt('03:15');

/*
| Generated report PDFs live in storage/app/exports, inside the storage-app
| volume. Their Redis status key self-expires; the file does not. Without this
| the directory grows for the life of the server, and the first symptom is
| MariaDB refusing writes because the host ran out of disk.
|
| In production the `scheduler` container runs schedule:work, so no host cron
| is needed — the note above about `* * * * *` applies to Herd only.
*/
Schedule::command('reports:prune-exports')->hourly();
