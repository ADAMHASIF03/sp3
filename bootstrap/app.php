<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // No `health: '/up'` here: Laravel's built-in health page is a Blade
        // view that PowerGrid's @theme directive breaks. See HealthController.
        then: function () {
        // Set default redirect for authenticated users
        Route::redirect('/home', '/dashboard');

        // Outside the web group: no session, no cookies, no CSRF.
        Route::get('/up', \App\Http\Controllers\HealthController::class)->name('health');
    }
    )
    /*
    this is a cache. where we bundle all the 3 middleware.
    admin,lecturer,student and we turn it into a array call alias.
    when we creating a routes we will call an alias  instead of calling middleware directly.
    why we do this
    it makes codes more clear and clean to maintain
    it will affect performance if in big prodcution code. ( well i never in that industry.  yet...  )
    */


    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
        'admin'    => \App\Http\Middleware\AdminMiddleware::class,
        'lecturer' => \App\Http\Middleware\LectureMiddleware::class,
        'student'  => \App\Http\Middleware\StudentMiddleware::class,
        'lecturer.department' => \App\Http\Middleware\EnsureLecturerHasDepartment::class,
        ]);

        // A password change or admin reset ends every other session for that
        // account. AuthenticateSession handles a changed hash (and remember-me
        // cookies); LogoutResetAccounts handles a cleared (NULL) password, which
        // AuthenticateSession skips.
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\LogoutResetAccounts::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
