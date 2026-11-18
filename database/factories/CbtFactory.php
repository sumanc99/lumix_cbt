<?php

namespace Database\Factories;

use App\Models\Cbt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cbt>
 */
class CbtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            "title"=>fake()->name(),
            "duration"=>fake()->numberBetween(15,120),
            "total_questions"=>fake()->numberBetween(1,100),
            "total_marks"=>fake()->numberBetween(10,20),
            'status' => fake()->randomElement(['draft', 'published', 'closed'])
        ];


    }
}
