<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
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
            'cbt_id' => Cbt::factory(),
            'student_id' => Student::factory(),
            'access_code_id' => fn (array $attributes): int => AccessCode::factory()->create([
                'cbt_id' => $attributes['cbt_id'],
                'student_id' => $attributes['student_id'],
            ])->id,
            'status' => AttemptStatus::InProgress,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'submitted_at' => null,
            'question_order' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'status' => AttemptStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }
}
