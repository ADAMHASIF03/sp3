<?php

use App\Livewire\Admin\AdminDashboard;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | The cache must hold plain arrays, never PHP objects.
 |
 | Turning cached text back into an object is a known attack path if APP_KEY
 | leaks, so Laravel 13's cache config blocks it (serializable_classes = false).
 | AdminDashboard used to cache the raw DB::select() result (stdClass objects),
 | which would come back broken under that setting.
 */

/** Every value in the test cache (array store) whose key starts with $prefix. */
function cachedValues(string $prefix): array
{
    $store = Cache::store()->getStore();
    $storage = (fn () => $this->storage)->call($store);

    return collect($storage)
        ->filter(fn ($entry, $key) => str_starts_with($key, $prefix))
        ->map(fn ($entry) => $entry['value'])
        ->all();
}

/** True if $value is, or contains, an object at any depth. */
function containsObject(mixed $value): bool
{
    if (is_object($value)) {
        return true;
    }

    return is_array($value) && collect($value)->contains(fn ($v) => containsObject($v));
}

it('caches the faculty response rates as plain arrays, not objects', function () {
    $world = qaWorld();
    qaEnrol(qaStudent($world), qaLecturer($world), $world);

    $this->actingAs(qaUser('Admin'));
    Livewire::test(AdminDashboard::class);

    $cached = cachedValues('dashboard.faculty_rates.');

    expect($cached)->not->toBeEmpty()
        ->and(containsObject($cached))->toBeFalse();
});

it('shows the faculty rates both when computed and when read back from the cache', function () {
    $world = qaWorld();
    qaEnrol(qaStudent($world), qaLecturer($world), $world);

    $this->actingAs(qaUser('Admin'));

    Livewire::test(AdminDashboard::class)->assertSee('FACULTY OF EDUCATION');  // computed
    Livewire::test(AdminDashboard::class)->assertSee('FACULTY OF EDUCATION');  // from cache
});
