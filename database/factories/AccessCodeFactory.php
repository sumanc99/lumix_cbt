<?php

namespace Database\Factories;

use App\Models\AccessCode;
use App\Models\Cbt;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessCode>
 */
class AccessCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cbt_id'=> Cbt::factory(),
            'student_id'=> Student::factory(),
            'code'=> fake()->word(),
        ];
    }
}
