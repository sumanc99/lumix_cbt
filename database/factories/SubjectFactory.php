<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $suffix = fake()->unique()->numberBetween(1, 999);

        return [
            'name' => "Subject {$suffix}",
            'code' => "SUB{$suffix}",
            'is_general' => false,
            'is_active' => true,
        ];
    }

    public function general(): static
    {
        return $this->state(fn (): array => [
            'is_general' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
