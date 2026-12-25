<?php

use App\Actions\Academic\PromoteStudentsAction;
use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Actions\Assessment\PublishAssessmentAction;
use App\Actions\Assessment\SaveQuestionAction;
use App\Enums\AssessmentCategory;
use App\Enums\EnrollmentStatus;
use App\Models\AcademicSession;
use App\Models\AccessCode;
use App\Models\AssessmentType;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\Term;
use App\Models\User;
use App\Services\ResultCsvExportService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\AssessmentTypeSeeder;
use Database\Seeders\SubjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('full end-to-end CBT lifecycle works across tests, examinations, eligibility, scoring, reporting, and progression', function () {
    $this->seed([
        AcademicStructureSeeder::class,
        SubjectSeeder::class,
        AssessmentTypeSeeder::class,
    ]);

    $session = AcademicSession::current();
    $term = Term::current();
    $sss1 = SchoolClass::query()->where('name', 'SSS 1')->firstOrFail();
    $sss1A = ClassArm::query()->where('school_class_id', $sss1->id)->where('name', 'A')->firstOrFail();
    $sss1B = ClassArm::query()->where('school_class_id', $sss1->id)->where('name', 'B')->firstOrFail();

    $science = SubjectCategory::query()->where('slug', 'science')->firstOrFail();
    $arts = SubjectCategory::query()->where('slug', 'arts')->firstOrFail();

    $math = Subject::query()->where('code', 'MTH')->firstOrFail();
    $physics = Subject::query()->where('code', 'PHY')->firstOrFail();

    $ca1Type = AssessmentType::query()->where('slug', 'ca-1')->firstOrFail();
    $examType = AssessmentType::query()->where('slug', 'first-term-examination')->firstOrFail();

    $scienceStudent = Student::factory()->create(['admission_number' => 'STU-SCI-001', 'fullname' => 'Ngozi Science']);
    $artsStudent = Student::factory()->create(['admission_number' => 'STU-ART-002', 'fullname' => 'Bola Arts']);

    StudentEnrollment::query()->create([
        'student_id' => $scienceStudent->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $sss1->id,
        'class_arm_id' => $sss1A->id,
        'subject_category_id' => $science->id,
        'status' => EnrollmentStatus::Active,
    ]);

    StudentEnrollment::query()->create([
        'student_id' => $artsStudent->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $sss1->id,
        'class_arm_id' => $sss1B->id,
        'subject_category_id' => $arts->id,
        'status' => EnrollmentStatus::Active,
    ]);

    // 1. Create a Mathematics Test (General) and a Physics Examination (Science)
    $mathTest = Cbt::factory()->draft()->create([
        'assessment_type_id' => $ca1Type->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $sss1->id,
        'subject_id' => $math->id,
        'title' => 'SSS 1 Mathematics CA 1',
        'total_questions' => 2,
        'total_marks' => 3.00,
        'show_result_immediately' => true,
    ]);

    $physicsExam = Cbt::factory()->draft()->create([
        'assessment_type_id' => $examType->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $sss1->id,
        'subject_id' => $physics->id,
        'title' => 'SSS 1 Physics First Term Exam',
        'total_questions' => 1,
        'total_marks' => 10.00,
        'show_result_immediately' => false,
    ]);

    $saveQuestion = app(SaveQuestionAction::class);

    $mQ1 = $saveQuestion->execute($mathTest, ['question' => '2 + 2 = ?', 'mark' => 1.5], [
        ['option_text' => '4', 'is_correct' => true],
        ['option_text' => '5', 'is_correct' => false],
    ]);
    $mQ2 = $saveQuestion->execute($mathTest, ['question' => '3 x 3 = ?', 'mark' => 1.5], [
        ['option_text' => '6', 'is_correct' => false],
        ['option_text' => '9', 'is_correct' => true],
    ]);
    $pQ1 = $saveQuestion->execute($physicsExam, ['question' => 'Unit of force?', 'mark' => 10], [
        ['option_text' => 'Newton', 'is_correct' => true],
        ['option_text' => 'Joule', 'is_correct' => false],
    ]);

    // 2. Activate both assessments and generate access codes
    $publisher = app(PublishAssessmentAction::class);
    $codeGenerator = app(GenerateAccessCodesAction::class);

    $publisher->activate($mathTest);
    $publisher->activate($physicsExam);

    $mathCodes = $codeGenerator->execute($mathTest->fresh());
    $physicsCodes = $codeGenerator->execute($physicsExam->fresh());

    expect($mathCodes)->toBe(['created' => 2, 'skipped' => 0])
        ->and($physicsCodes)->toBe(['created' => 1, 'skipped' => 0]);

    $scienceMathCode = AccessCode::query()->where('cbt_id', $mathTest->id)->where('student_id', $scienceStudent->id)->firstOrFail();
    $sciencePhysicsCode = AccessCode::query()->where('cbt_id', $physicsExam->id)->where('student_id', $scienceStudent->id)->firstOrFail();

    // 3. Science student completes Mathematics CA 1 (Test)
    $this->post(route('cbt.access-code.store'), ['access_code' => $scienceMathCode->code])->assertRedirect(route('cbt.instructions'));
    $this->post(route('cbt.start'));
    $mathAttempt = Attempt::query()->where('access_code_id', $scienceMathCode->id)->firstOrFail();

    $this->get(route('cbt.attempt.take', $mathAttempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/AssessmentRunner')
            ->missing('questions.0.options.0.is_correct')
        );

    $this->putJson(route('cbt.attempt.answers.upsert', $mathAttempt), [
        'question_id' => $mQ1->id,
        'option_id' => $mQ1->correctOption->id,
    ])->assertOk();

    $this->putJson(route('cbt.attempt.answers.upsert', $mathAttempt), [
        'question_id' => $mQ2->id,
        'option_id' => $mQ2->correctOption->id,
    ])->assertOk();

    $this->post(route('cbt.attempt.submit', $mathAttempt))
        ->assertRedirect(route('cbt.attempt.submitted', $mathAttempt));

    $this->post(route('cbt.exit'))->assertRedirect(route('home'));

    // 4. Science student completes Physics First Term Exam (Examination)
    $this->post(route('cbt.access-code.store'), ['access_code' => $sciencePhysicsCode->code])->assertRedirect(route('cbt.instructions'));
    $this->post(route('cbt.start'));
    $physicsAttempt = Attempt::query()->where('access_code_id', $sciencePhysicsCode->id)->firstOrFail();

    $this->putJson(route('cbt.attempt.answers.upsert', $physicsAttempt), [
        'question_id' => $pQ1->id,
        'option_id' => $pQ1->correctOption->id,
    ])->assertOk();

    $this->post(route('cbt.attempt.submit', $physicsAttempt))
        ->assertRedirect(route('cbt.attempt.submitted', $physicsAttempt));

    // 5. Verify strict separation between Test results and Examination results
    $testResults = Result::query()->forCategory(AssessmentCategory::Test)->get();
    $examResults = Result::query()->forCategory(AssessmentCategory::Examination)->get();

    expect($testResults)->toHaveCount(1)
        ->and((float) $testResults->first()->score)->toBe(3.0)
        ->and($examResults)->toHaveCount(1)
        ->and((float) $examResults->first()->score)->toBe(10.0);

    $testOnlyCsv = app(ResultCsvExportService::class)->toCsv(
        Result::query()->forCategory(AssessmentCategory::Test)
    );

    expect($testOnlyCsv)
        ->toContain('SSS 1 Mathematics CA 1')
        ->not->toContain('SSS 1 Physics First Term Exam');

    // 6. Promote Science student to next academic session and verify historical arm snapshot remains SSS 1A
    $nextSession = AcademicSession::factory()->create(['name' => '2027/2028']);
    $promotion = app(PromoteStudentsAction::class)->execute(collect([$scienceStudent]), $session, $nextSession);

    expect($promotion)->toBe(['promoted' => 1, 'graduated' => 0, 'skipped' => 0])
        ->and($testResults->first()->fresh()->load('classArm.schoolClass')->classArm->full_name)->toBe('SSS 1A');
});

test('access code endpoint enforces brute-force rate limiting', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->from(route('home'))
            ->post(route('cbt.access-code.store'), ['access_code' => "WRONG{$i}"])
            ->assertRedirect(route('home'));
    }

    $this->post(route('cbt.access-code.store'), ['access_code' => 'WRONG11'])
        ->assertTooManyRequests();
});

test('Filament admin sidebar displays Lumix CBT branding and all navigation groups and resources', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin')
        ->assertOk()
        ->assertSee('Lumix CBT')
        ->assertSee('CBT Assessments')
        ->assertSee('Assessment Types')
        ->assertSee('Students')
        ->assertSee('Academic Sessions')
        ->assertSee('School Sections')
        ->assertSee('Classes')
        ->assertSee('Subject Categories')
        ->assertSee('Subjects')
        ->assertSee('Results');
});
