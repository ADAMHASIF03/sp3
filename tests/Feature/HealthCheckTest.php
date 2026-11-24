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

use Illuminate\Support\Facades\Redis;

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

it('answers /up without rendering a Blade view, so a package directive cannot break it', function () {
    // PowerGrid registers a global @theme directive; Laravel's own health page
    // has a Tailwind "@theme {" block in its CSS, which Blade turned into a
    // call to PowerGrid's theme() and a 500. /up must not depend on Blade.
    Redis::shouldReceive('ping')->once()->andReturn(true);

    $this->get('/up')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('ok');
});

it('never shows the error behind an unhealthy /up', function () {
    Redis::shouldReceive('ping')->once()->andThrow(new RedisException('Connection refused at 10.0.0.5:6379'));

    $this->get('/up')
        ->assertStatus(500)
        ->assertDontSee('10.0.0.5')
        ->assertDontSee('Connection refused');
});

it('returns 500 from /up when Redis is unreachable', function () {
    // Nothing listens on port 1, so the connection is refused immediately.
    config([
        'database.redis.default.host' => '127.0.0.1',
        'database.redis.default.port' => 1,
        'database.redis.default.timeout' => 1,
    ]);

    $this->get('/up')->assertStatus(500);
});
