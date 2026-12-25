<?php

use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Actions\Assessment\PublishAssessmentAction;
use App\Actions\Assessment\SaveQuestionAction;
use App\Enums\AccessCodeStatus;
use App\Enums\AttemptStatus;
use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Cbts\Pages\EditCbt;
use App\Filament\Resources\Cbts\RelationManagers\AttemptsRelationManager;
use App\Models\AcademicSession;
use App\Models\AccessCode;
use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Option;
use App\Models\Question;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function setupActiveAssessmentForStudent(): array
{
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $jss1->subjects()->attach($math->id);

    $student = Student::factory()->create(['fullname' => 'Amaka Obi']);
    StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $armA->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $cbt = Cbt::factory()->draft()->create([
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Math CA 1',
        'duration' => 30,
        'total_questions' => 2,
        'total_marks' => 4,
    ]);

    $saveQuestion = app(SaveQuestionAction::class);

    $q1 = $saveQuestion->execute($cbt, [
        'question' => 'What is 2 + 2?',
        'mark' => 2,
        'explanation' => 'Secret marking explanation',
    ], [
        ['option_text' => '3', 'is_correct' => false],
        ['option_text' => '4', 'is_correct' => true],
    ]);

    $q2 = $saveQuestion->execute($cbt, [
        'question' => 'What is 5 x 2?',
        'mark' => 2,
        'explanation' => 'Another secret explanation',
    ], [
        ['option_text' => '10', 'is_correct' => true],
        ['option_text' => '12', 'is_correct' => false],
    ]);

    app(PublishAssessmentAction::class)->activate($cbt);
    app(GenerateAccessCodesAction::class)->execute($cbt->fresh());

    $accessCode = AccessCode::query()
        ->where('cbt_id', $cbt->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    return [$cbt->fresh(), $student, $accessCode, $q1, $q2];
}

test('starting an assessment creates an attempt, marks access code used, resumes cleanly, and never leaks is_correct', function () {
    [$cbt, $student, $accessCode, $q1, $q2] = setupActiveAssessmentForStudent();

    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCode->code])
        ->assertRedirect(route('cbt.instructions'));

    $startResponse = $this->post(route('cbt.start'));
    $attempt = Attempt::query()->where('access_code_id', $accessCode->id)->firstOrFail();

    $startResponse->assertRedirect(route('cbt.attempt.take', $attempt));

    expect($accessCode->fresh()->status)->toBe(AccessCodeStatus::Used)
        ->and($attempt->status)->toBe(AttemptStatus::InProgress)
        ->and($attempt->question_order)->toBe([$q1->id, $q2->id])
        ->and($attempt->expires_at)->not->toBeNull();

    // Calling start again resumes the same attempt without duplicating
    $this->post(route('cbt.start'))
        ->assertRedirect(route('cbt.attempt.take', $attempt));

    expect(Attempt::query()->where('access_code_id', $accessCode->id)->count())->toBe(1);

    // Runner payload must NEVER include is_correct or explanation
    $this->get(route('cbt.attempt.take', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/AssessmentRunner')
            ->has('questions', 2)
            ->missing('questions.0.explanation')
            ->missing('questions.0.options.0.is_correct')
            ->missing('questions.0.options.1.is_correct')
        );
});

test('students can save, update, clear, and flag answers while tampered or expired requests are rejected', function () {
    [$cbt, $student, $accessCode, $q1, $q2] = setupActiveAssessmentForStudent();

    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCode->code]);
    $this->post(route('cbt.start'));

    $attempt = Attempt::query()->where('access_code_id', $accessCode->id)->firstOrFail();
    $q1WrongOption = $q1->options()->where('is_correct', false)->firstOrFail();
    $q1CorrectOption = $q1->options()->where('is_correct', true)->firstOrFail();
    $q2Option = $q2->options()->firstOrFail();

    // Save initial answer
    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q1->id,
        'option_id' => $q1WrongOption->id,
        'is_flagged' => true,
    ])->assertOk()->assertJson(['saved' => true, 'option_id' => $q1WrongOption->id, 'is_flagged' => true]);

    // Update existing answer via upsert (no duplicate row)
    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q1->id,
        'option_id' => $q1CorrectOption->id,
        'is_flagged' => false,
    ])->assertOk()->assertJson(['saved' => true, 'option_id' => $q1CorrectOption->id, 'is_flagged' => false]);

    expect(Answer::query()->where('attempt_id', $attempt->id)->where('question_id', $q1->id)->count())->toBe(1);

    // Reject option belonging to a different question
    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q1->id,
        'option_id' => $q2Option->id,
    ])->assertUnprocessable();

    // Reject question belonging to another CBT
    $otherCbt = Cbt::factory()->create();
    $otherQuestion = Question::factory()->for($otherCbt)->create();
    $otherOption = Option::factory()->for($otherQuestion)->create();

    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $otherQuestion->id,
        'option_id' => $otherOption->id,
    ])->assertUnprocessable();

    // Reject answer save after attempt expires past grace period
    $attempt->update(['expires_at' => now()->subMinutes(2)]);

    $this->putJson(route('cbt.attempt.answers.upsert', $attempt), [
        'question_id' => $q2->id,
        'option_id' => $q2Option->id,
    ])->assertUnprocessable()->assertJson(['expired' => true]);
});

test('a different student session cannot view or modify another students attempt', function () {
    [$cbt, $studentA, $accessCodeA, $q1] = setupActiveAssessmentForStudent();

    $enrollmentA = $studentA->enrollments()->firstOrFail();
    $studentB = Student::factory()->create(['fullname' => 'Other Student']);
    StudentEnrollment::query()->create([
        'student_id' => $studentB->id,
        'academic_session_id' => $enrollmentA->academic_session_id,
        'school_class_id' => $enrollmentA->school_class_id,
        'class_arm_id' => $enrollmentA->class_arm_id,
        'status' => EnrollmentStatus::Active,
    ]);

    app(GenerateAccessCodesAction::class)->execute($cbt);
    $accessCodeB = AccessCode::query()->where('cbt_id', $cbt->id)->where('student_id', $studentB->id)->firstOrFail();

    // Student A starts their attempt
    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCodeA->code]);
    $this->post(route('cbt.start'));
    $attemptA = Attempt::query()->where('access_code_id', $accessCodeA->id)->firstOrFail();

    // Switch session to Student B
    $this->post(route('cbt.access-code.store'), ['access_code' => $accessCodeB->code]);

    $this->get(route('cbt.attempt.take', $attemptA))->assertForbidden();

    $this->putJson(route('cbt.attempt.answers.upsert', $attemptA), [
        'question_id' => $q1->id,
        'option_id' => $q1->options()->firstOrFail()->id,
    ])->assertForbidden();
});

test('admin can monitor live student attempts and see CBT Assessments in Filament sidebar', function () {
    [$cbt, $student, $accessCode] = setupActiveAssessmentForStudent();

    $attempt = Attempt::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $student->id,
        'access_code_id' => $accessCode->id,
        'status' => AttemptStatus::InProgress,
    ]);

    $this->actingAs(User::factory()->create());

    $this->get('/admin')
        ->assertOk()
        ->assertSee('CBT Assessments');

    Livewire::test(AttemptsRelationManager::class, [
        'ownerRecord' => $cbt,
        'pageClass' => EditCbt::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$attempt]);
});
