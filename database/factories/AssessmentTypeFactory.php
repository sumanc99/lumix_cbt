<?php

namespace Database\Factories;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AssessmentType>
 */
class AssessmentTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Assessment Type '.fake()->unique()->numberBetween(1, 999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'category' => AssessmentCategory::Test,
            'default_max_score' => 20.00,
            'is_active' => true,
        ];
    }

    public function test(): static
    {
        return $this->state(fn (): array => [
            'category' => AssessmentCategory::Test,
            'default_max_score' => 20.00,
        ]);
    }

    public function examination(): static
    {
        return $this->state(fn (): array => [
            'category' => AssessmentCategory::Examination,
            'default_max_score' => 60.00,
        ]);
    }
}
