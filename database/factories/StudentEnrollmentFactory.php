<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEnrollment>
 */
class StudentEnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'school_class_id' => SchoolClass::factory(),
            'class_arm_id' => fn (array $attributes) => ClassArm::factory()->create([
                'school_class_id' => $attributes['school_class_id'],
            ])->id,
            'subject_category_id' => null,
            'status' => EnrollmentStatus::Active,
        ];
    }
}
