<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * GET /up — the post-deploy gate in deploy.yml and the uptime probe.
 *
 * Runs the same checks as Laravel's built-in health route (the DiagnosingHealth
 * listener in AppServiceProvider: MariaDB `select 1`, Redis `ping`), but answers
 * in plain text instead of rendering Laravel's Blade page:
 *
 *  - That page has a Tailwind "@theme {" block in its CSS. PowerGrid registers a
 *    global @theme Blade directive, so Blade turned the CSS into a call to
 *    PowerGrid's theme() and /up returned 500 even when everything was healthy.
 *    A health check must not depend on views or packages.
 *  - That page also printed the exception message. This one never does: the
 *    error is reported to the log, the response only says "unhealthy".
 *
 * Registered without middleware (bootstrap/app.php), so no session or cookie.
 */
class HealthController
{
    public function __invoke(): Response
    {
        try {
            Event::dispatch(new DiagnosingHealth);
        } catch (Throwable $e) {
            report($e);

            return $this->plain("unhealthy\n", 500);
        }

        return $this->plain("ok\n", 200);
    }

    private function plain(string $body, int $status): Response
    {
        return response($body, $status, [
            'Content-Type'  => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
