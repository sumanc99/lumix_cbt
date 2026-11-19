<?php

namespace Database\Factories;

use App\Models\Attempt;
use App\Models\Result;
use App\Models\Cbt;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Result>
 */
class ResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cbt_id'=>Cbt::factory(),
            'student_id'=>Student::factory(),
            'attempt_id'=>Attempt::factory(),
            'score'=>fake()->numberBetween(0,100),
            'finalized_at'=>fake()->dateTimeBetween('-1 month', 'now'),            
        ];
    }
}
