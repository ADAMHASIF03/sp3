<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Department> */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'department_code'  => 'J' . strtoupper($this->faker->unique()->lexify('??')),
            'department_name'  => 'JABATAN ' . strtoupper($this->faker->words(2, true)),
            'faculty_id'       => Faculty::factory(),
            'head_lecturer_id' => null,
        ];
    }

    /**
     * Attach a KJ. Creates a lecturer in this department if none given.
     */
    public function withHead(?User $head = null): static
    {
        return $this->afterCreating(function (Department $department) use ($head) {
            $head ??= User::factory()->lecturer()->create([
                'department_id' => $department->id,
            ]);

            $department->forceFill(['head_lecturer_id' => $head->id])->save();
        });
    }
}
