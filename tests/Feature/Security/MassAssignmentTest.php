<?php

use App\Models\User;

it('ignores role sent through mass assignment', function () {
    $user = User::factory()->student()->create();

    $user->update(['role' => 'admin']);

    expect($user->fresh()->role)->toBe('student');
});

it('ignores role sent through create', function () {
    $user = User::create([
        'name'     => 'Test',
        'email'    => 'test@uis.edu.my',
        'password' => bcrypt('secret'),
        'role'     => 'admin',        // must be silently dropped
    ]);

    expect($user->fresh()->role)->not->toBe('admin');
});
