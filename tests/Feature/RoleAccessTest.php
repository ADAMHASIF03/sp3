<?php

use App\Models\User;

it('lets an admin open the admin dashboard', function () {
    // 1. ARRANGE — set up the situation
    $admin = User::factory()->admin()->create();

    // 2. ACT — do the thing a real user would do
    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    // 3. ASSERT — check what happened
    $response->assertOk();   // HTTP 200, page loaded
});

it('sends a student away from the admin dashboard', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('home'));   // AdminMiddleware kicks them out
});

it('sends a guest to the login page', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));
});
