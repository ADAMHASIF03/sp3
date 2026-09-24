<?php

use App\Livewire\Settings\Profile;
use App\Models\User;
use Livewire\Livewire;

/*
 * Profile data for students and lecturers comes from BTM's import, so only an
 * Admin may edit their own name and email here (Profile::canEdit()).
 *
 * The starter kit's email-verification and self-delete tests were removed:
 * there is no email_verified_at column (sign-in proves the mailbox with an
 * emailed code instead) and DeleteUserForm no longer exists.
 */

test('profile page is displayed', function () {
    $this->actingAs(User::factory()->student()->create());

    $this->get('/settings/profile')->assertOk();
});

test('an admin can update their profile information', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Profile::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $admin->refresh();

    expect($admin->name)->toBe('Test User')
        ->and($admin->email)->toBe('test@example.com');
});

test('an admin is asked to type the email in lower case (the form validates, the model then stores it as given)', function () {
    $admin = User::factory()->admin()->create(['email' => 'before@example.com']);

    $this->actingAs($admin);

    Livewire::test(Profile::class)
        ->set('email', 'Test@Example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['email' => 'lowercase']);

    expect($admin->refresh()->email)->toBe('before@example.com');
});

test('a student cannot change their profile information', function () {
    $student = User::factory()->student()->create(['name' => 'Original Name']);

    $this->actingAs($student);

    Livewire::test(Profile::class)
        ->set('name', 'Hacked Name')
        ->call('updateProfileInformation')
        ->assertForbidden();

    expect($student->refresh()->name)->toBe('Original Name');
});

test('a lecturer cannot change their profile information', function () {
    $lecturer = User::factory()->lecturer()->create(['name' => 'Original Name']);

    $this->actingAs($lecturer);

    Livewire::test(Profile::class)
        ->set('name', 'Hacked Name')
        ->call('updateProfileInformation')
        ->assertForbidden();

    expect($lecturer->refresh()->name)->toBe('Original Name');
});
