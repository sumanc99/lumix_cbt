<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use App\Models\SchoolSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = fake()->unique()->numberBetween(1, 999);

        return [
            'school_section_id' => SchoolSection::factory(),
            'name' => "Class {$level}",
            'level_order' => $level,
            'next_class_id' => null,
            'is_terminal' => false,
        ];
    }

    public function terminal(): static
    {
        return $this->state(fn (): array => [
            'next_class_id' => null,
            'is_terminal' => true,
        ]);
    }
}
