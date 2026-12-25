<?php

namespace App\Actions\Academic;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromoteStudentsAction
{
    /**
     * Promote eligible students from a source session to a target session using configured class progression paths.
     *
     * @param  Collection<int, Student>  $students
     * @return array{promoted: int, graduated: int, skipped: int}
     */
    public function execute(
        Collection $students,
        AcademicSession $sourceSession,
        AcademicSession $targetSession,
        ?string $preferredArmName = null
    ): array {
        if ($sourceSession->getKey() === $targetSession->getKey()) {
            throw ValidationException::withMessages([
                'target_session_id' => 'Target academic session must be different from the source academic session.',
            ]);
        }

        $promoted = 0;
        $graduated = 0;
        $skipped = 0;

        DB::transaction(function () use ($students, $sourceSession, $targetSession, $preferredArmName, &$promoted, &$graduated, &$skipped): void {
            foreach ($students as $student) {
                $sourceEnrollment = StudentEnrollment::query()
                    ->with(['schoolClass.nextClass', 'classArm'])
                    ->where('student_id', $student->getKey())
                    ->where('academic_session_id', $sourceSession->getKey())
                    ->where('status', EnrollmentStatus::Active)
                    ->first();

                if ($sourceEnrollment === null) {
                    $skipped++;

                    continue;
                }

                $currentClass = $sourceEnrollment->schoolClass;

                if ($currentClass->is_terminal) {
                    $sourceEnrollment->update(['status' => EnrollmentStatus::Graduated]);
                    $student->update(['status' => StudentStatus::Graduated]);
                    $graduated++;

                    continue;
                }

                $nextClass = $currentClass->nextClass;

                if ($nextClass === null) {
                    $skipped++;

                    continue;
                }

                $alreadyEnrolledInTarget = StudentEnrollment::query()
                    ->where('student_id', $student->getKey())
                    ->where('academic_session_id', $targetSession->getKey())
                    ->exists();

                if ($alreadyEnrolledInTarget) {
                    $skipped++;

                    continue;
                }

                $targetArm = $this->resolveTargetArm(
                    $nextClass,
                    $preferredArmName ?? $sourceEnrollment->classArm->name
                );

                if ($targetArm === null) {
                    $skipped++;

                    continue;
                }

                $sourceEnrollment->update(['status' => EnrollmentStatus::Promoted]);

                StudentEnrollment::query()->create([
                    'student_id' => $student->getKey(),
                    'academic_session_id' => $targetSession->getKey(),
                    'school_class_id' => $nextClass->getKey(),
                    'class_arm_id' => $targetArm->getKey(),
                    'subject_category_id' => $sourceEnrollment->subject_category_id,
                    'status' => EnrollmentStatus::Active,
                ]);

                $promoted++;
            }
        });

        return [
            'promoted' => $promoted,
            'graduated' => $graduated,
            'skipped' => $skipped,
        ];
    }

    protected function resolveTargetArm(SchoolClass $nextClass, ?string $desiredArmName): ?ClassArm
    {
        if (filled($desiredArmName)) {
            $matchingArm = $nextClass->classArms()
                ->where('is_active', true)
                ->where('name', $desiredArmName)
                ->first();

            if ($matchingArm !== null) {
                return $matchingArm;
            }
        }

        return $nextClass->classArms()
            ->where('is_active', true)
            ->orderBy('name')
            ->first();
    }
}
