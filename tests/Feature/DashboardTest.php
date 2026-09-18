<?php

use App\Models\User;

/*
 * /dashboard is a router, not a page: it reads the role and forwards. The
 * starter-kit version of this file expected it to render, which it never did.
 */

test('guests are sent to the login screen', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('each role lands on its own dashboard', function (string $role, string $route) {
    $this->actingAs(User::factory()->create()->forceFill(['role' => $role]));

    $this->get('/dashboard')->assertRedirect(route($route));
})->with([
    ['Admin',    'admin.dashboard'],
    ['Lecturer', 'lecturer.dashboard'],
    ['Student',  'student.dashboard'],
]);

test('an account with no role is sent back to the front page', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')->assertRedirect('/');
});
