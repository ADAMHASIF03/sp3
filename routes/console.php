<?php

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

Schedule::command('model:prune', ['--model' => [LoginCode::class]])
    ->dailyAt('03:15');
