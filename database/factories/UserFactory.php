<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 *
 * The starter-kit version of this factory wrote columns this schema does not
 * have — email_verified_at (no such column), and staff_number / matric_number,
 * which live on `lecturers` and `student`, not on `users`. Anything calling
 * User::factory() blew up on an unknown column, which is why the inherited
 * auth tests were dead.
 *
 * Roles are 'Admin' | 'Lecturer' | 'Student' — an ENUM, so the casing matters.
 * role is not fillable, so the states below go through forceFill.
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'           => fake()->name(),
            'email'          => fake()->unique()->safeEmail(),
            'password'       => static::$password ??= bcrypt('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Imported but never signed in — no password, so login sends a code. */
    public function unactivated(): static
    {
        return $this->state(fn () => ['password' => null]);
    }

    /** No mailbox on file, so no verification code can be sent. */
    public function withoutEmail(): static
    {
        return $this->state(fn () => ['email' => null]);
    }

    public function admin(): static
    {
        return $this->role('Admin');
    }

    public function lecturer(): static
    {
        return $this->role('Lecturer');
    }

    public function student(): static
    {
        return $this->role('Student');
    }

    /** role is guarded, so it is set after the model is made. */
    protected function role(string $role): static
    {
        return $this->afterMaking(fn (User $user) => $user->forceFill(['role' => $role]))
            ->afterCreating(fn (User $user) => $user->forceFill(['role' => $role])->save());
    }
}
