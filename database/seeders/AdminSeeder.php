<?php

namespace Database\Seeders;

use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The ONLY way an admin account is created.
 *
 *   ADMIN_SEED_NAME="System Administrator"
 *   ADMIN_SEED_EMAIL=someone@uis.edu.my
 *   php artisan db:seed --class=AdminSeeder
 *
 * - No password is seeded: the admin activates via the emailed verification code.
 * - Re-running updates name/role but never touches an existing password.
 * - role is set with forceFill — it is deliberately not mass-assignable.
 * - Refuses an email that already belongs to a student or lecturer, so a typo
 *   can never promote a teaching/student account to Admin.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name  = trim((string) config('admin.seed_name')) ?: 'System Administrator';
        $email = strtolower(trim((string) config('admin.seed_email')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->command?->error('ADMIN_SEED_EMAIL is missing or invalid. Skipping admin seed.');
            return;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $belongsToAcademic = Lecturer::where('users_id', $user->id)->exists()
                || Student::where('users_id', $user->id)->exists();

            if ($belongsToAcademic || ($user->role && $user->role !== 'Admin')) {
                $this->command?->error("{$email} already belongs to a {$user->role} account. Refusing to make it Admin.");
                return;
            }
        } else {
            $user = new User();
            $user->email    = $email;
            $user->password = null;   // activates via emailed code
        }

        $user->name = $name;
        $user->forceFill(['role' => 'Admin'])->save();

        $this->command?->info($user->wasRecentlyCreated
            ? "Admin {$email} created. They activate by logging in and requesting a verification code."
            : "Admin {$email} updated (password unchanged).");
    }
}
