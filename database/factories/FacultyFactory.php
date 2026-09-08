<?php

namespace Database\Factories;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Faculty> */
class FacultyFactory extends Factory
{
    protected $model = Faculty::class;

    public function definition(): array
    {
        return [
            'faculty_code' => 'S' . $this->faker->unique()->numberBetween(1, 99),
            'faculty_name' => 'FAKULTI ' . strtoupper($this->faker->words(2, true)),
        ];
    }
}
