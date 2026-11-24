<?php

use App\Models\Faculty;
use App\Models\Lecturer;
use Illuminate\Database\LazyLoadingViolationException;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | N+1 guard (AppServiceProvider). Laravel only flags a relation loaded on a
 | model that came from a list of models — one query per row. Loading a
 | relation on a single record stays allowed.
 */

it('turns the lazy-loading guard on', function () {
    expect(Faculty::preventsLazyLoading())->toBeTrue();
});

it('fails when a relation is loaded per row of a list', function () {
    $world = qaWorld();
    qaLecturer($world, '9001');
    qaLecturer($world, '9002');

    $lecturers = Lecturer::query()->get();   // a list: 2+ models

    expect(fn () => $lecturers->each(fn (Lecturer $l) => $l->user?->name))
        ->toThrow(LazyLoadingViolationException::class);
});

it('allows the same relation when it is eager loaded', function () {
    $world = qaWorld();
    qaLecturer($world, '9001');
    qaLecturer($world, '9002');

    $names = Lecturer::with('user')->get()->map(fn (Lecturer $l) => $l->user?->name);

    expect($names)->toHaveCount(2);
});

it('still allows lazy loading on a single record', function () {
    $world    = qaWorld();
    $lecturer = qaLecturer($world, '9001');

    expect(Lecturer::find($lecturer->lecturer_id)->user)->not->toBeNull();
});
