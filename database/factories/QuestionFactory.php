<?php

namespace Database\Factories;

use App\Models\Cbt;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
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
            'question' => fake()->sentence().'?',
            'image_path' => null,
            'type' => 'mcq',
            'mark' => fake()->randomElement([1, 1.5, 2, 2.5, 5]),
            'position' => 0,
            'explanation' => null,
        ];
    }
}
