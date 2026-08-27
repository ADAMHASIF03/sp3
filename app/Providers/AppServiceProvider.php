<?php

namespace App\Providers;
use Livewire\Livewire;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\LectureMiddleware;
use App\Http\Middleware\StudentMiddleware;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
    }

}
