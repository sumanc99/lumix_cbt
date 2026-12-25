<?php

use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Actions\Assessment\PublishAssessmentAction;
use App\Actions\Assessment\SaveQuestionAction;
use App\Enums\AttemptStatus;
use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Cbts\Pages\EditCbt;
use App\Filament\Resources\Cbts\RelationManagers\AttemptsRelationManager;
use App\Models\AcademicSession;
use App\Models\AccessCode;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function setupScorableAssessment(bool $showResultImmediately = false): array
{
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armB = ClassArm::factory()->for($jss1)->create(['name' => 'B']);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $jss1->subjects()->attach($math->id);

    $student = Student::factory()->create(['fullname' => 'Kemi Adeyemi']);
    StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $armB->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $cbt = Cbt::factory()->draft()->create([
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => null,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Mathematics Test',
        'duration' => 30,
        'total_questions' => 3,
        'total_marks' => 5.00,
        'show_result_immediately' => $showResultImmediately,
    ]);

    $saveQuestion = app(SaveQuestionAction::class);

    $q1 = $saveQuestion->execute($cbt, ['question' => 'Q1?', 'mark' => 1.5], [
        ['option_text' => 'Right 1', 'is_correct' => true],
        ['option_text' => 'Wrong 1', 'is_correct' => false],
    ]);

    $q2 = $saveQuestion->execute($cbt, ['question' => 'Q2?', 'mark' => 2.5], [
        ['option_text' => 'Wrong 2', 'is_correct' => false],
        ['option_text' => 'Right 2', 'is_correct' => true],
    ]);

    $q3 = $saveQuestion->execute($cbt, ['question' => 'Q3?', 'mark' => 1.0], [
        ['option_text' => 'Right 3', 'is_correct' => true],
        ['option_text' => 'Wrong 3', 'is_correct' => false],
    ]);

    app(PublishAssessmentAction::class)->activate($cbt);
    app(GenerateAccessCodesAction::class)->execute($cbt->fresh());

    $accessCode = AccessCode::query()
        ->where('cbt_id', $cbt->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    return [$cbt->fresh(), $student, $armB, $accessCode, $q1, $q2, $q3];
}

test('submitting an attempt scores decimal marks accurately, snapshots class arm, prevents duplicates, and hides score when configured', function () {
    [$cbt, $student, $armB, $accessCode, $q1, $q2, $q3] = setupScorableAssessment(showResultImmediately: false);

    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCode->code]);
    $this->post(route('cbt.start'));
    $attempt = Attempt::query()->where('access_code_id', $accessCode->id)->firstOrFail();

    // Q1 correct (1.5), Q2 wrong (0), Q3 unanswered (0) -> 1.5 / 5.0 = 30.00%
    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q1->id,
        'option_id' => $q1->correctOption->id,
    ])->assertOk();

    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q2->id,
        'option_id' => $q2->options()->where('is_correct', false)->firstOrFail()->id,
    ])->assertOk();

    // Submit twice (simulating double-click)
    $this->post(route('cbt.attempt.submit', $attempt))
        ->assertRedirect(route('cbt.attempt.submitted', $attempt));

    $this->post(route('cbt.attempt.submit', $attempt))
        ->assertRedirect(route('cbt.attempt.submitted', $attempt));

    expect(Result::query()->where('attempt_id', $attempt->id)->count())->toBe(1);

    $result = Result::query()->where('attempt_id', $attempt->id)->firstOrFail();

    expect($attempt->fresh()->status)->toBe(AttemptStatus::Submitted)
        ->and($result->class_arm_id)->toBe($armB->id)
        ->and((float) $result->score)->toBe(1.5)
        ->and((float) $result->total_marks)->toBe(5.0)
        ->and((float) $result->percentage)->toBe(30.0)
        ->and($result->total_questions)->toBe(3)
        ->and($result->correct_answers)->toBe(1)
        ->and($result->wrong_answers)->toBe(1)
        ->and($result->unanswered)->toBe(1);

    // Immediate score must be null when show_result_immediately is false
    $this->get(route('cbt.attempt.submitted', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/AssessmentSubmitted')
            ->where('result', null)
            ->where('submission.answered_count', 2)
        );
});

test('submission confirmation displays score breakdown when show_result_immediately is enabled', function () {
    [$cbt, $student, $armB, $accessCode, $q1, $q2] = setupScorableAssessment(showResultImmediately: true);

    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCode->code]);
    $this->post(route('cbt.start'));
    $attempt = Attempt::query()->where('access_code_id', $accessCode->id)->firstOrFail();

    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q1->id,
        'option_id' => $q1->correctOption->id,
    ]);

    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q2->id,
        'option_id' => $q2->correctOption->id,
    ]);

    $this->post(route('cbt.attempt.submit', $attempt))
        ->assertRedirect(route('cbt.attempt.submitted', $attempt));

    $this->get(route('cbt.attempt.submitted', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/AssessmentSubmitted')
            ->where('result.score', 4)
            ->where('result.total_marks', 5)
            ->where('result.percentage', 80)
            ->where('result.correct_answers', 2)
            ->where('result.unanswered', 1)
        );
});

test('close expired attempts command auto-submits expired attempts and leaves active attempts running', function () {
    [$cbt, $studentA, $armB, $accessCodeA, $q1] = setupScorableAssessment();

    $enrollmentA = $studentA->enrollments()->firstOrFail();
    $studentB = Student::factory()->create();
    StudentEnrollment::query()->create([
        'student_id' => $studentB->id,
        'academic_session_id' => $enrollmentA->academic_session_id,
        'school_class_id' => $enrollmentA->school_class_id,
        'class_arm_id' => $enrollmentA->class_arm_id,
        'status' => EnrollmentStatus::Active,
    ]);
    app(GenerateAccessCodesAction::class)->execute($cbt);
    $accessCodeB = AccessCode::query()->where('cbt_id', $cbt->id)->where('student_id', $studentB->id)->firstOrFail();

    $expiredAttempt = Attempt::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $studentA->id,
        'access_code_id' => $accessCodeA->id,
        'status' => AttemptStatus::InProgress,
        'started_at' => now()->subHour(),
        'expires_at' => now()->subMinutes(5),
    ]);

    $activeAttempt = Attempt::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $studentB->id,
        'access_code_id' => $accessCodeB->id,
        'status' => AttemptStatus::InProgress,
        'started_at' => now(),
        'expires_at' => now()->addMinutes(20),
    ]);

    $this->artisan('cbt:close-expired-attempts')->assertSuccessful();

    expect($expiredAttempt->fresh()->status)->toBe(AttemptStatus::AutoSubmitted)
        ->and($expiredAttempt->fresh()->result)->not->toBeNull()
        ->and($activeAttempt->fresh()->status)->toBe(AttemptStatus::InProgress)
        ->and($activeAttempt->fresh()->result)->toBeNull();
});

test('admin can force submit and score an in-progress attempt in Filament', function () {
    [$cbt, $student, $armB, $accessCode, $q1] = setupScorableAssessment();

    $attempt = Attempt::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $student->id,
        'access_code_id' => $accessCode->id,
        'status' => AttemptStatus::InProgress,
    ]);

    $attempt->answers()->create([
        'question_id' => $q1->id,
        'option_id' => $q1->correctOption->id,
        'answered_at' => now(),
    ]);

    $this->actingAs(User::factory()->create());

    Livewire::test(AttemptsRelationManager::class, [
        'ownerRecord' => $cbt,
        'pageClass' => EditCbt::class,
    ])
        ->callAction(TestAction::make('force_submit')->table($attempt))
        ->assertHasNoActionErrors();

    expect($attempt->fresh()->status)->toBe(AttemptStatus::AutoSubmitted)
        ->and((float) $attempt->fresh()->result?->score)->toBe(1.5);
});
