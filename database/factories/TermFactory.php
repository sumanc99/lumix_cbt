<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_session_id' => AcademicSession::factory(),
            'name' => fake()->unique()->randomElement(['First Term', 'Second Term', 'Third Term', 'Term '.fake()->unique()->numberBetween(4, 999)]),
            'order' => fake()->numberBetween(1, 3),
            'starts_at' => now()->startOfMonth(),
            'ends_at' => now()->addMonths(3)->endOfMonth(),
            'is_active' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'is_active' => true,
        ]);
    }
}
