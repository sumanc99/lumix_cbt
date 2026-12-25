<?php

namespace Database\Factories;

use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\Result;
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
        $totalMarks = 100.00;
        $score = fake()->numberBetween(0, 100);

        return [
            'cbt_id' => Cbt::factory(),
            'student_id' => Student::factory(),
            'attempt_id' => Attempt::factory(),
            'class_arm_id' => null,
            'score' => $score,
            'total_marks' => $totalMarks,
            'percentage' => round(($score / $totalMarks) * 100, 2),
            'total_questions' => 10,
            'correct_answers' => (int) floor($score / 10),
            'wrong_answers' => 10 - (int) floor($score / 10),
            'unanswered' => 0,
            'finalized_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
