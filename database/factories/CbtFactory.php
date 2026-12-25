<?php

namespace Database\Factories;

use App\Enums\AssessmentStatus;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\Cbt;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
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
            'assessment_type_id' => AssessmentType::factory()->test(),
            'academic_session_id' => AcademicSession::factory(),
            'term_id' => fn (array $attributes): int => Term::factory()->create([
                'academic_session_id' => $attributes['academic_session_id'],
            ])->id,
            'school_class_id' => SchoolClass::factory(),
            'subject_id' => function (array $attributes): int {
                $subject = Subject::factory()->general()->create();
                $subject->schoolClasses()->attach($attributes['school_class_id'], ['is_compulsory' => true]);

                return $subject->id;
            },
            'class_arm_id' => null,
            'title' => fake()->sentence(3),
            'instructions' => fake()->paragraph(),
            'duration' => fake()->numberBetween(15, 120),
            'total_questions' => fake()->numberBetween(5, 50),
            'total_marks' => fake()->numberBetween(10, 100),
            'starts_at' => null,
            'ends_at' => null,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'max_attempts' => 1,
            'show_result_immediately' => false,
            'status' => AssessmentStatus::Draft,
        ];
    }

    public function test(): static
    {
        return $this->state(fn (): array => [
            'assessment_type_id' => AssessmentType::factory()->test(),
        ]);
    }

    public function examination(): static
    {
        return $this->state(fn (): array => [
            'assessment_type_id' => AssessmentType::factory()->examination(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => AssessmentStatus::Draft]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => AssessmentStatus::Published]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => AssessmentStatus::Active]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['status' => AssessmentStatus::Completed]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => ['status' => AssessmentStatus::Closed]);
    }
}
