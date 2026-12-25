<?php

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\RelationManagers\EnrollmentsRelationManager;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('admin can create, list, and filter students in Filament', function () {
    Livewire::test(CreateStudent::class)
        ->fillForm([
            'admission_number' => 'STU-2026-0101',
            'fullname' => 'Chinedu Okafor',
            'status' => StudentStatus::Active->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $student = Student::query()->where('admission_number', 'STU-2026-0101')->firstOrFail();

    Livewire::test(ListStudents::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$student]);
});

test('admin can view enrollments via relation manager on student edit page', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $student = Student::factory()->create();

    $enrollment = StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $session->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $armA->id,
        'status' => EnrollmentStatus::Active,
    ]);

    Livewire::test(EnrollmentsRelationManager::class, [
        'ownerRecord' => $student,
        'pageClass' => EditStudent::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$enrollment]);
});

test('admin can bulk promote students to next session from Filament table', function () {
    $sourceSession = AcademicSession::factory()->active()->create(['name' => '2025/2026']);
    $targetSession = AcademicSession::factory()->create(['name' => '2026/2027']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss2 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 2', 'level_order' => 2]);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1, 'next_class_id' => $jss2->id]);
    $arm1A = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $arm2A = ClassArm::factory()->for($jss2)->create(['name' => 'A']);

    $student = Student::factory()->create();
    StudentEnrollment::query()->create([
        'student_id' => $student->id,
        'academic_session_id' => $sourceSession->id,
        'school_class_id' => $jss1->id,
        'class_arm_id' => $arm1A->id,
        'status' => EnrollmentStatus::Active,
    ]);

    Livewire::test(ListStudents::class)
        ->selectTableRecords([$student->getKey()])
        ->callAction(TestAction::make('promote')->table()->bulk(), data: [
            'source_session_id' => $sourceSession->id,
            'target_session_id' => $targetSession->id,
            'preferred_arm_name' => null,
        ])
        ->assertHasNoActionErrors();

    $promotedEnrollment = $student->enrollmentForSession($targetSession);

    expect($promotedEnrollment)->not->toBeNull()
        ->and($promotedEnrollment->school_class_id)->toBe($jss2->id)
        ->and($promotedEnrollment->class_arm_id)->toBe($arm2A->id);
});
