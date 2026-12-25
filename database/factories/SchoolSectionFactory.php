<?php

namespace Database\Factories;

use App\Models\SchoolSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolSection>
 */
class SchoolSectionFactory extends Factory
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
            'name' => "School Section {$suffix}",
            'code' => "SEC{$suffix}",
            'order' => $suffix,
        ];
    }
}
