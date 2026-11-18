<?php

namespace Database\Factories;

use App\Models\AccessCode;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attempt>
 */
class AttemptFactory extends Factory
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
            'access_code_id'=> AccessCode::factory(),
        ];
    }
}
