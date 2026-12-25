<?php

use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Actions\Assessment\PublishAssessmentAction;
use App\Actions\Assessment\SaveQuestionAction;
use App\Enums\AccessCodeStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AttemptStatus;
use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Cbts\Pages\EditCbt;
use App\Filament\Resources\Cbts\RelationManagers\AccessCodeRelationManager;
use App\Models\AcademicSession;
use App\Models\AccessCode;
use App\Models\AssessmentType;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Question;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\Term;
use App\Models\User;
use App\Services\AssessmentEligibilityService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeReadyAssessment(array $overrides = []): Cbt
{
    $cbt = Cbt::factory()->draft()->create(array_merge([
        'total_questions' => 2,
        'total_marks' => 4.00,
    ], $overrides));

    $saveQuestion = app(SaveQuestionAction::class);

    $saveQuestion->execute($cbt, ['question' => 'Q1?', 'mark' => 2], [
        ['option_text' => 'Correct', 'is_correct' => true],
        ['option_text' => 'Wrong', 'is_correct' => false],
    ]);

    $saveQuestion->execute($cbt, ['question' => 'Q2?', 'mark' => 2], [
        ['option_text' => 'Wrong', 'is_correct' => false],
        ['option_text' => 'Correct', 'is_correct' => true],
    ]);

    return $cbt;
}

test('publish assessment action blocks incomplete or mismatched assessments and allows ready ones', function () {
    $action = app(PublishAssessmentAction::class);

    $emptyCbt = Cbt::factory()->draft()->create(['total_questions' => 2, 'total_marks' => 4]);
    expect(fn () => $action->publish($emptyCbt))->toThrow(ValidationException::class);

    $brokenOptionsCbt = Cbt::factory()->draft()->create(['total_questions' => 1, 'total_marks' => 2]);
    Question::factory()->for($brokenOptionsCbt)->create(['mark' => 2]);
    expect(fn () => $action->publish($brokenOptionsCbt))->toThrow(ValidationException::class);

    $readyCbt = makeReadyAssessment();
    $action->publish($readyCbt);
    expect($readyCbt->fresh()->status)->toBe(AssessmentStatus::Published);

    $action->activate($readyCbt->fresh());
    expect($readyCbt->fresh()->status)->toBe(AssessmentStatus::Active);
});

test('eligibility service filters by session, class, optional arm, and subject category', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $sss = SchoolSection::factory()->create(['name' => 'Senior Secondary School', 'code' => 'SSS']);
    $sss1 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 1', 'level_order' => 4]);
    $sss2 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 2', 'level_order' => 5]);
    $arm1A = ClassArm::factory()->for($sss1)->create(['name' => 'A']);
    $arm1B = ClassArm::factory()->for($sss1)->create(['name' => 'B']);
    $arm2A = ClassArm::factory()->for($sss2)->create(['name' => 'A']);

    $science = SubjectCategory::factory()->create(['name' => 'Science', 'slug' => 'science']);
    $arts = SubjectCategory::factory()->create(['name' => 'Arts', 'slug' => 'arts']);
    $physics = Subject::factory()->create(['name' => 'Physics', 'code' => 'PHY']);
    $physics->categories()->attach($science->id);
    $sss1->subjects()->attach($physics->id);

    $science1A = Student::factory()->create(['fullname' => 'Science 1A']);
    $science1B = Student::factory()->create(['fullname' => 'Science 1B']);
    $arts1A = Student::factory()->create(['fullname' => 'Arts 1A']);
    $science2A = Student::factory()->create(['fullname' => 'Science 2A']);

    StudentEnrollment::query()->create(['student_id' => $science1A->id, 'academic_session_id' => $session->id, 'school_class_id' => $sss1->id, 'class_arm_id' => $arm1A->id, 'subject_category_id' => $science->id, 'status' => EnrollmentStatus::Active]);
    StudentEnrollment::query()->create(['student_id' => $science1B->id, 'academic_session_id' => $session->id, 'school_class_id' => $sss1->id, 'class_arm_id' => $arm1B->id, 'subject_category_id' => $science->id, 'status' => EnrollmentStatus::Active]);
    StudentEnrollment::query()->create(['student_id' => $arts1A->id, 'academic_session_id' => $session->id, 'school_class_id' => $sss1->id, 'class_arm_id' => $arm1A->id, 'subject_category_id' => $arts->id, 'status' => EnrollmentStatus::Active]);
    StudentEnrollment::query()->create(['student_id' => $science2A->id, 'academic_session_id' => $session->id, 'school_class_id' => $sss2->id, 'class_arm_id' => $arm2A->id, 'subject_category_id' => $science->id, 'status' => EnrollmentStatus::Active]);

    $armSpecificCbt = Cbt::factory()->create([
        'assessment_type_id' => AssessmentType::factory()->test()->create()->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $sss1->id,
        'class_arm_id' => $arm1A->id,
        'subject_id' => $physics->id,
    ]);

    $eligibility = app(AssessmentEligibilityService::class);

    expect($eligibility->eligibleStudentsQuery($armSpecificCbt)->pluck('id')->all())
        ->toBe([$science1A->id]);

    $wholeClassCbt = Cbt::factory()->create([
        'assessment_type_id' => AssessmentType::factory()->examination()->create()->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $sss1->id,
        'class_arm_id' => null,
        'subject_id' => $physics->id,
    ]);

    expect($eligibility->eligibleStudentsQuery($wholeClassCbt)->pluck('id')->all())
        ->toEqualCanonicalizing([$science1A->id, $science1B->id]);
});

test('students can enter a valid access code, resume unexpired attempts, and invalid or revoked codes are rejected', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $jss1->subjects()->attach($math->id);

    $student = Student::factory()->create(['fullname' => 'Tunde Bakare']);
    StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $armA->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $cbt = makeReadyAssessment([
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Mathematics CA 1',
    ]);

    app(PublishAssessmentAction::class)->activate($cbt);
    $generated = app(GenerateAccessCodesAction::class)->execute($cbt->fresh());

    expect($generated)->toBe(['created' => 1, 'skipped' => 0]);

    $accessCode = AccessCode::query()->where('cbt_id', $cbt->id)->where('student_id', $student->id)->firstOrFail();

    // Direct access without CBT session is redirected home
    $this->get(route('cbt.instructions'))->assertRedirect(route('home'));

    // Invalid code fails validation
    $this->from(route('home'))
        ->post(route('cbt.access-code.store'), ['access_code' => 'INVALID99'])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('access_code');

    // Valid code (case-insensitive) starts scoped CBT session and renders instructions
    $this->post(route('cbt.access-code.store'), ['access_code' => strtolower($accessCode->code)])
        ->assertRedirect(route('cbt.instructions'));

    $this->get(route('cbt.instructions'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/AssessmentInstructions')
            ->where('student.fullname', 'Tunde Bakare')
            ->where('assessment.title', 'JSS 1 Mathematics CA 1')
            ->where('canResume', false)
        );

    // Student CBT session cannot access Filament admin panel
    $this->get('/admin')->assertRedirect('/admin/login');

    // Used code with unexpired in-progress attempt allows seamless resume
    $accessCode->update(['status' => AccessCodeStatus::Used, 'used_at' => now()]);
    $attempt = Attempt::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $student->id,
        'access_code_id' => $accessCode->id,
        'status' => AttemptStatus::InProgress,
        'started_at' => now()->subMinutes(5),
        'expires_at' => now()->addMinutes(25),
    ]);

    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCode->code])
        ->assertRedirect(route('cbt.instructions'));

    $this->get(route('cbt.instructions'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/AssessmentInstructions')
            ->where('canResume', true)
        );

    // Submitted attempt blocks re-entry with same access code
    $attempt->update(['status' => AttemptStatus::Submitted, 'submitted_at' => now()]);

    $this->from(route('home'))
        ->post(route('cbt.access-code.store'), ['access_code' => $accessCode->code])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('access_code');
});

test('admin can generate access codes from AccessCodeRelationManager in Filament', function () {
    $this->actingAs(User::factory()->create());

    $session = AcademicSession::factory()->active()->create();
    $term = Term::factory()->for($session)->active()->create();
    $section = SchoolSection::factory()->create();
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics']);
    $jss1->subjects()->attach($math->id);

    $student = Student::factory()->create();
    StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $armA->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $cbt = makeReadyAssessment([
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
    ]);

    Livewire::test(AccessCodeRelationManager::class, [
        'ownerRecord' => $cbt,
        'pageClass' => EditCbt::class,
    ])
        ->assertOk()
        ->callAction(TestAction::make('generate')->table())
        ->assertHasNoActionErrors();

    expect($cbt->accessCode()->count())->toBe(1);
});
