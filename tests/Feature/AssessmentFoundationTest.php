<?php

use App\Enums\AssessmentCategory;
use App\Enums\AssessmentStatus;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Subject;
use App\Models\Term;
use Database\Seeders\AssessmentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('multiple tests and examinations share the Cbt model and can be queried separately', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $jss1->subjects()->attach($math->id, ['is_compulsory' => true]);

    $ca1Type = AssessmentType::factory()->test()->create(['name' => 'CA 1', 'slug' => 'ca-1']);
    $ca2Type = AssessmentType::factory()->test()->create(['name' => 'CA 2', 'slug' => 'ca-2']);
    $examType = AssessmentType::factory()->examination()->create(['name' => 'First Term Examination', 'slug' => 'first-term-exam']);

    $ca1 = Cbt::factory()->create([
        'assessment_type_id' => $ca1Type->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Mathematics CA 1',
        'total_marks' => 10.50,
    ]);

    $ca2 = Cbt::factory()->create([
        'assessment_type_id' => $ca2Type->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Mathematics CA 2',
        'total_marks' => 10.00,
    ]);

    $exam = Cbt::factory()->create([
        'assessment_type_id' => $examType->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Mathematics First Term Exam',
        'total_marks' => 60.00,
    ]);

    expect($ca1->isTest())->toBeTrue()
        ->and($exam->isExamination())->toBeTrue()
        ->and($ca1->status)->toBe(AssessmentStatus::Draft)
        ->and(Cbt::query()->tests()->pluck('id')->all())->toEqualCanonicalizing([$ca1->id, $ca2->id])
        ->and(Cbt::query()->examinations()->pluck('id')->all())->toBe([$exam->id]);
});

test('assessment rejects mismatched term, arm, unassigned subject, or invalid schedule window', function () {
    $sessionA = AcademicSession::factory()->create(['name' => '2025/2026']);
    $sessionB = AcademicSession::factory()->create(['name' => '2026/2027']);
    $termA = Term::factory()->for($sessionA)->create(['name' => 'First Term']);
    $termB = Term::factory()->for($sessionB)->create(['name' => 'First Term']);

    $section = SchoolSection::factory()->create();
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $jss2 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 2', 'level_order' => 2]);
    $jss2Arm = ClassArm::factory()->for($jss2)->create(['name' => 'A']);

    $assignedSubject = Subject::factory()->general()->create(['name' => 'Mathematics']);
    $unassignedSubject = Subject::factory()->create(['name' => 'Physics']);
    $jss1->subjects()->attach($assignedSubject->id);

    $type = AssessmentType::factory()->test()->create();

    expect(fn () => Cbt::factory()->create([
        'assessment_type_id' => $type->id,
        'academic_session_id' => $sessionA->id,
        'term_id' => $termB->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $assignedSubject->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => Cbt::factory()->create([
        'assessment_type_id' => $type->id,
        'academic_session_id' => $sessionA->id,
        'term_id' => $termA->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $jss2Arm->id,
        'subject_id' => $assignedSubject->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => Cbt::factory()->create([
        'assessment_type_id' => $type->id,
        'academic_session_id' => $sessionA->id,
        'term_id' => $termA->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $unassignedSubject->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => Cbt::factory()->create([
        'assessment_type_id' => $type->id,
        'academic_session_id' => $sessionA->id,
        'term_id' => $termA->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $assignedSubject->id,
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addMinutes(30),
    ]))->toThrow(ValidationException::class);
});

test('assessment enforces valid lifecycle status transitions', function () {
    $cbt = Cbt::factory()->draft()->create();

    expect(fn () => $cbt->transitionTo(AssessmentStatus::Active))
        ->toThrow(ValidationException::class);

    $cbt->transitionTo(AssessmentStatus::Published);
    expect($cbt->fresh()->status)->toBe(AssessmentStatus::Published);

    $cbt->transitionTo(AssessmentStatus::Active);
    expect($cbt->fresh()->status)->toBe(AssessmentStatus::Active);

    expect(fn () => $cbt->transitionTo(AssessmentStatus::Draft))
        ->toThrow(ValidationException::class);

    $cbt->transitionTo(AssessmentStatus::Completed);
    $cbt->transitionTo(AssessmentStatus::Closed);

    expect($cbt->fresh()->status)->toBe(AssessmentStatus::Closed);

    expect(fn () => $cbt->transitionTo(AssessmentStatus::Active))
        ->toThrow(ValidationException::class);
});

test('assessment type seeder seeds tests and examinations idempotently', function () {
    $this->seed(AssessmentTypeSeeder::class);
    $this->seed(AssessmentTypeSeeder::class);

    expect(AssessmentType::query()->count())->toBe(8)
        ->and(AssessmentType::query()->ofCategory(AssessmentCategory::Test)->count())->toBe(5)
        ->and(AssessmentType::query()->ofCategory(AssessmentCategory::Examination)->count())->toBe(3);
});
