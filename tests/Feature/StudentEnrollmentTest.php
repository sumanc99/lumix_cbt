<?php

use App\Actions\Academic\PromoteStudentsAction;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SubjectCategory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('a student can be enrolled per academic session and currentEnrollment resolves the active session', function () {
    $oldSession = AcademicSession::factory()->create(['name' => '2025/2026', 'is_active' => false]);
    $activeSession = AcademicSession::factory()->active()->create(['name' => '2026/2027']);

    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $jss2 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 2', 'level_order' => 2]);
    $arm1A = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $arm2B = ClassArm::factory()->for($jss2)->create(['name' => 'B']);

    $student = Student::factory()->create(['fullname' => 'Ada Lovelace']);

    StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $oldSession->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $arm1A->id,
        'status' => EnrollmentStatus::Promoted,
    ]);

    $current = StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $activeSession->id,
        'school_class_id' => $jss2->id,
        'class_arm_id' => $arm2B->id,
        'status' => EnrollmentStatus::Active,
    ]);

    expect($student->enrollments()->count())->toBe(2)
        ->and($student->currentEnrollment?->id)->toBe($current->id)
        ->and($student->currentEnrollment?->classArm->full_name)->toBe('JSS 2B');

    expect(fn () => StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $activeSession->id,
        'school_class_id' => $jss2->id,
        'class_arm_id' => $arm2B->id,
        'status' => EnrollmentStatus::Active,
    ]))->toThrow(QueryException::class);
});

test('enrollment rejects a class arm that does not belong to the selected class', function () {
    $session = AcademicSession::factory()->active()->create();
    $section = SchoolSection::factory()->create();
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $jss2 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 2', 'level_order' => 2]);
    $jss2Arm = ClassArm::factory()->for($jss2)->create(['name' => 'A']);
    $student = Student::factory()->create();

    expect(fn () => StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $jss2Arm->id,
        'status' => EnrollmentStatus::Active,
    ]))->toThrow(ValidationException::class);
});

test('promote students action promotes along configured progression paths and graduates terminal students', function () {
    $sourceSession = AcademicSession::factory()->active()->create(['name' => '2025/2026']);
    $targetSession = AcademicSession::factory()->create(['name' => '2026/2027']);

    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $sss = SchoolSection::factory()->create(['name' => 'Senior Secondary School', 'code' => 'SSS']);

    $sss3 = SchoolClass::factory()->for($sss)->terminal()->create(['name' => 'SSS 3', 'level_order' => 6]);
    $jss2 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 2', 'level_order' => 2]);
    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1, 'next_class_id' => $jss2->id]);

    $jss1A = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $jss2A = ClassArm::factory()->for($jss2)->create(['name' => 'A']);
    $sss3A = ClassArm::factory()->for($sss3)->create(['name' => 'A']);

    $science = SubjectCategory::factory()->create(['name' => 'Science', 'slug' => 'science']);

    $juniorStudent = Student::factory()->create(['fullname' => 'Junior Student']);
    $graduatingStudent = Student::factory()->create(['fullname' => 'Senior Student']);

    $juniorSource = StudentEnrollment::query()->create([
        'student_id' => $juniorStudent->id,
        'academic_session_id' => $sourceSession->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $jss1A->id,
        'subject_category_id' => $science->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $seniorSource = StudentEnrollment::query()->create([
        'student_id' => $graduatingStudent->id,
        'academic_session_id' => $sourceSession->id,
        'school_class_id' => $sss3->id,
        'class_arm_id' => $sss3A->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $summary = app(PromoteStudentsAction::class)->execute(
        students: collect([$juniorStudent, $graduatingStudent]),
        sourceSession: $sourceSession,
        targetSession: $targetSession,
    );

    $juniorTarget = $juniorStudent->enrollmentForSession($targetSession);

    expect($summary)->toBe(['promoted' => 1, 'graduated' => 1, 'skipped' => 0])
        ->and($juniorSource->fresh()->status)->toBe(EnrollmentStatus::Promoted)
        ->and($juniorTarget)->not->toBeNull()
        ->and($juniorTarget->school_class_id)->toBe($jss2->id)
        ->and($juniorTarget->class_arm_id)->toBe($jss2A->id)
        ->and($juniorTarget->subject_category_id)->toBe($science->id)
        ->and($juniorTarget->status)->toBe(EnrollmentStatus::Active)
        ->and($seniorSource->fresh()->status)->toBe(EnrollmentStatus::Graduated)
        ->and($graduatingStudent->fresh()->status)->toBe(StudentStatus::Graduated);
});
