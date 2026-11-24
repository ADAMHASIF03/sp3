<?php

use App\Support\Toast;
use Illuminate\Support\Facades\File;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | One notification library: Flux toasts (23 Nov 2026).
 |
 | masmerise/livewire-toaster is gone. Every message is Flux::toast(), and a
 | message that has to survive a full redirect (Flux::toast() alone is lost
 | on one) goes through Toast::next(), which the layouts show on the next page.
 */

arch('app code does not use livewire-toaster')
    ->expect('Masmerise\Toaster')
    ->not->toBeUsed();

it('has no livewire-toaster left in views, JavaScript or CSS', function () {
    $offenders = collect(File::allFiles(resource_path()))
        ->filter(fn ($f) => str_contains(strtolower($f->getContents()), 'toaster'))
        ->map(fn ($f) => $f->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

it('no longer requires the livewire-toaster package', function () {
    $composer = json_decode(File::get(base_path('composer.json')), true);

    expect($composer['require'] ?? [])->not->toHaveKey('masmerise/livewire-toaster');
});

it('shows a toast queued for the next page', function () {
    $this->actingAs(qaUser('Student'))
        ->withSession([Toast::SESSION_KEY => Toast::payload('Hello from the last page', 'success')])
        ->get(route('settings.profile'))
        ->assertOk()
        ->assertSee('toast-show', false)
        ->assertSee('Hello from the last page', false);
});

it('shows a queued toast on the sign-in page too', function () {
    $this->withSession([Toast::SESSION_KEY => Toast::payload('Please sign in again.', 'danger')])
        ->get(route('home'))   // route('login') only redirects to '/'
        ->assertOk()
        ->assertSee('Please sign in again.', false);
});

it('escapes a queued toast instead of running it as HTML', function () {
    $this->actingAs(qaUser('Student'))
        ->withSession([Toast::SESSION_KEY => Toast::payload('<script>alert(1)</script>')])
        ->get(route('settings.profile'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});
