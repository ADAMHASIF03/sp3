<?php

/*
 * /up is the post-deploy gate in deploy.yml. It must report the app as down
 * when MariaDB or Redis is unreachable, not just when PHP fails to boot
 * (see the DiagnosingHealth listener in AppServiceProvider).
 *
 * The healthy case needs a real Redis: tests.yml runs a redis service for it.
 * Locally it is skipped when phpredis isn't installed or no Redis server is
 * running (Herd usually has none); in CI it always runs, so a broken /up
 * still fails the build there.
 */

function healthCheckRedisAnswers(): bool
{
    if (! extension_loaded('redis')) {
        return false;
    }

    $socket = @fsockopen(
        (string) config('database.redis.default.host', '127.0.0.1'),
        (int) config('database.redis.default.port', 6379),
        $errno,
        $errstr,
        1,
    );

    if ($socket === false) {
        return false;
    }

    fclose($socket);

    return true;
}

it('returns 200 from /up when MariaDB and Redis are reachable', function () {
    $this->get('/up')->assertOk();
})->skip(fn () => ! getenv('CI') && ! healthCheckRedisAnswers(), 'No Redis running locally; runs in CI');

it('returns 500 from /up when Redis is unreachable', function () {
    // Nothing listens on port 1, so the connection is refused immediately.
    config([
        'database.redis.default.host' => '127.0.0.1',
        'database.redis.default.port' => 1,
        'database.redis.default.timeout' => 1,
    ]);

    $this->get('/up')->assertStatus(500);
});
