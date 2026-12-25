<?php

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admission_number' => sprintf('STU-%d-%04d', now()->year, fake()->unique()->numberBetween(1, 9999)),
            'fullname' => fake()->name(),
            'status' => StudentStatus::Active,
        ];
    }

    public function graduated(): static
    {
        return $this->state(fn (): array => [
            'status' => StudentStatus::Graduated,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => StudentStatus::Inactive,
        ]);
    }
}
