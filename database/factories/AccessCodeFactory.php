<?php

namespace Database\Factories;

use App\Enums\AccessCodeStatus;
use App\Models\AccessCode;
use App\Models\Cbt;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AccessCode>
 */
class AccessCodeFactory extends Factory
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
            'code' => strtoupper(Str::random(8)),
            'status' => AccessCodeStatus::Active,
            'used_at' => null,
            'expires_at' => null,
        ];
    }

    public function used(): static
    {
        return $this->state(fn (): array => [
            'status' => AccessCodeStatus::Used,
            'used_at' => now(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => [
            'status' => AccessCodeStatus::Revoked,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => AccessCodeStatus::Expired,
            'expires_at' => now()->subHour(),
        ]);
    }
}
