<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
        // Set default redirect for authenticated users
        Route::redirect('/home', '/dashboard');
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
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
