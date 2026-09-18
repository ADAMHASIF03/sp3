<?php

use App\Models\Lecturer;
use App\Models\User;
use Database\Seeders\AdminSeeder;

it('creates an Admin with the role actually saved and no password', function () {
    config(['admin.seed_email' => 'Head.Admin@UIS.edu.my', 'admin.seed_name' => 'Head Admin']);

    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'head.admin@uis.edu.my')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe('Admin')
        ->and($admin->name)->toBe('Head Admin')
        ->and($admin->password)->toBeNull();
});

it('keeps an existing admin password when re-run', function () {
    config(['admin.seed_email' => 'admin@uis.edu.my']);
    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'admin@uis.edu.my')->first();
    $admin->password = 'a-long-secret-password';
    $admin->save();
    $hash = $admin->fresh()->password;

    $this->seed(AdminSeeder::class);

    expect(User::where('email', 'admin@uis.edu.my')->count())->toBe(1)
        ->and($admin->fresh()->password)->toBe($hash);
});

it('does nothing when the seed email is blank or invalid', function (?string $email) {
    config(['admin.seed_email' => $email]);
    $before = User::count();

    $this->seed(AdminSeeder::class);

    expect(User::count())->toBe($before)
        ->and(User::where('role', 'Admin')->exists())->toBeFalse();
})->with([null, '', 'not-an-email']);

it('refuses to promote an email that belongs to a lecturer', function () {
    $user = User::create(['name' => 'Lecturer', 'email' => 'lect@uis.edu.my', 'password' => null]);
    $user->forceFill(['role' => 'Lecturer'])->save();
    Lecturer::create(['staff_number' => '1454', 'users_id' => $user->id]);

    config(['admin.seed_email' => 'lect@uis.edu.my']);
    $this->seed(AdminSeeder::class);

    expect($user->fresh()->role)->toBe('Lecturer');
});
