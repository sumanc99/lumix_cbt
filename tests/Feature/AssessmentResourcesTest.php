<?php

use App\Enums\AssessmentCategory;
use App\Enums\AssessmentStatus;
use App\Filament\Resources\AssessmentTypes\Pages\CreateAssessmentType;
use App\Filament\Resources\AssessmentTypes\Pages\ListAssessmentTypes;
use App\Filament\Resources\Cbts\Pages\CreateCbt;
use App\Filament\Resources\Cbts\Pages\ListCbts;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('admin can create and list assessment types in Filament', function () {
    Livewire::test(CreateAssessmentType::class)
        ->fillForm([
            'name' => 'First Continuous Assessment (CA 1)',
            'slug' => 'ca-1',
            'category' => AssessmentCategory::Test->value,
            'default_max_score' => 10,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $type = AssessmentType::query()->where('slug', 'ca-1')->firstOrFail();

    Livewire::test(ListAssessmentTypes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$type]);
});

test('admin can create and filter tests and examinations in Filament', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $jss1->subjects()->attach($math->id);

    $testType = AssessmentType::factory()->test()->create(['name' => 'CA 1', 'slug' => 'ca-1']);
    $examType = AssessmentType::factory()->examination()->create(['name' => 'First Term Exam', 'slug' => 'first-term-exam']);

    Livewire::test(CreateCbt::class)
        ->fillForm([
            'title' => 'JSS 1A Mathematics CA 1',
            'assessment_type_id' => $testType->id,
            'instructions' => 'Answer all questions carefully.',
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $jss1->id,
            'class_arm_id' => $armA->id,
            'subject_id' => $math->id,
            'duration' => 30,
            'total_questions' => 15,
            'total_marks' => 15.5,
            'max_attempts' => 1,
            'status' => AssessmentStatus::Draft->value,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'show_result_immediately' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $testCbt = Cbt::query()->where('title', 'JSS 1A Mathematics CA 1')->firstOrFail();
    $examCbt = Cbt::factory()->create([
        'assessment_type_id' => $examType->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Mathematics First Term Exam',
    ]);

    Livewire::test(ListCbts::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$testCbt, $examCbt])
        ->filterTable('category', AssessmentCategory::Test->value)
        ->assertCanSeeTableRecords([$testCbt])
        ->assertCanNotSeeTableRecords([$examCbt]);
});
