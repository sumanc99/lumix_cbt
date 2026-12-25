<?php

namespace App\Services;

use App\Enums\AccessCodeStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AttemptStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\AccessCode;
use App\Models\Cbt;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class AssessmentEligibilityService
{
    /**
     * Query all students eligible to take the given assessment.
     *
     * @return Builder<Student>
     */
    public function eligibleStudentsQuery(Cbt $cbt): Builder
    {
        $cbt->loadMissing('subject.categories');

        $subject = $cbt->subject;
        $categoryIds = ($subject !== null && ! $subject->is_general)
            ? $subject->categories->pluck('id')->all()
            : [];

        return Student::query()
            ->where('status', StudentStatus::Active->value)
            ->whereHas('enrollments', function (Builder $enrollmentQuery) use ($cbt, $categoryIds): void {
                $enrollmentQuery
                    ->where('academic_session_id', $cbt->academic_session_id)
                    ->where('school_class_id', $cbt->school_class_id)
                    ->where('status', EnrollmentStatus::Active->value);

                if ($cbt->class_arm_id !== null) {
                    $enrollmentQuery->where('class_arm_id', $cbt->class_arm_id);
                }

                if ($categoryIds !== []) {
                    $enrollmentQuery->whereIn('subject_category_id', $categoryIds);
                }
            });
    }

    public function isStudentEligible(Student $student, Cbt $cbt): bool
    {
        return $this->eligibleStudentsQuery($cbt)
            ->whereKey($student->getKey())
            ->exists();
    }

    /**
     * Validate a submitted access code and verify assessment availability, student eligibility, and resumability.
     */
    public function verifyAccessCode(string $rawCode): AccessCode
    {
        $normalizedCode = strtoupper(trim($rawCode));

        $accessCode = AccessCode::query()
            ->with([
                'student',
                'attempt',
                'cbt.assessmentType',
                'cbt.subject.categories',
                'cbt.schoolClass',
                'cbt.classArm',
                'cbt.academicSession',
                'cbt.term',
            ])
            ->where('code', $normalizedCode)
            ->first();

        if ($accessCode === null) {
            throw ValidationException::withMessages([
                'access_code' => 'Invalid access code. Please check the code and try again.',
            ]);
        }

        if ($accessCode->status === AccessCodeStatus::Revoked) {
            throw ValidationException::withMessages([
                'access_code' => 'This access code has been revoked.',
            ]);
        }

        if ($accessCode->isExpired()) {
            throw ValidationException::withMessages([
                'access_code' => 'This access code has expired.',
            ]);
        }

        $cbt = $accessCode->cbt;
        $student = $accessCode->student;

        if ($cbt === null || $student === null) {
            throw ValidationException::withMessages([
                'access_code' => 'This access code is no longer valid.',
            ]);
        }

        if ($cbt->status !== AssessmentStatus::Active) {
            throw ValidationException::withMessages([
                'access_code' => 'This assessment is not currently active.',
            ]);
        }

        if ($cbt->starts_at !== null && now()->lessThan($cbt->starts_at)) {
            throw ValidationException::withMessages([
                'access_code' => 'This assessment has not started yet.',
            ]);
        }

        if ($cbt->ends_at !== null && now()->greaterThan($cbt->ends_at)) {
            throw ValidationException::withMessages([
                'access_code' => 'The time window for this assessment has ended.',
            ]);
        }

        if (! $this->isStudentEligible($student, $cbt)) {
            throw ValidationException::withMessages([
                'access_code' => 'You are not eligible to take this assessment.',
            ]);
        }

        if ($accessCode->status === AccessCodeStatus::Used) {
            $attempt = $accessCode->attempt;

            if ($attempt !== null && $attempt->status === AttemptStatus::InProgress && ! $attempt->isExpired()) {
                return $accessCode;
            }

            throw ValidationException::withMessages([
                'access_code' => 'This access code has already been used.',
            ]);
        }

        $completedAttempts = $cbt->attempts()
            ->where('student_id', $student->getKey())
            ->where('status', '!=', AttemptStatus::InProgress->value)
            ->count();

        if ($completedAttempts >= $cbt->max_attempts) {
            throw ValidationException::withMessages([
                'access_code' => 'You have reached the maximum number of attempts for this assessment.',
            ]);
        }

        return $accessCode;
    }
}
