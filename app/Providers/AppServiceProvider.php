<?php

namespace App\Providers;

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\LectureMiddleware;
use App\Http\Middleware\StudentMiddleware;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
            $this->app['request']->server->set('HTTPS', true);
        }

        // Re-run role middleware on every Livewire update, not just page load.
        // Without this, only `auth` persists — role checks are skipped on
        // POST /livewire/update, leaving component actions unauthorized.
        Livewire::addPersistentMiddleware([
            AdminMiddleware::class,
            LectureMiddleware::class,
            StudentMiddleware::class,
        ]);

        // One password rule for the whole system. Both the login screen and
        // Settings > Password call Password::defaults(), so changing it here
        // changes it everywhere.
        //
        // No uncompromised() check: it calls the Have I Been Pwned API on every
        // password change, and a request that hangs would block activation for
        // 2,800 students during evaluation week.
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers());

        // /up checks the services the app cannot run without, not just that
        // PHP booted. Any exception here makes /up return 500, which is what
        // the post-deploy check in deploy.yml waits on.
        Event::listen(DiagnosingHealth::class, function () {
            DB::select('select 1');
            Redis::ping();
        });
    }
}
