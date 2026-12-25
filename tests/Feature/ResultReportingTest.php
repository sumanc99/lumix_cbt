<?php

use App\Enums\AssessmentCategory;
use App\Filament\Resources\Cbts\Pages\EditCbt;
use App\Filament\Resources\Cbts\RelationManagers\ResultsRelationManager as CbtResultsRelationManager;
use App\Filament\Resources\Results\Pages\ListResults;
use App\Filament\Resources\Results\Pages\ViewResult;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\RelationManagers\ResultsRelationManager as StudentResultsRelationManager;
use App\Filament\Widgets\AssessmentActivityWidget;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\ResultCsvExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('result filters cleanly separate Mathematics tests from examinations across classes, arms, and terms', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term1 = Term::factory()->for($session)->active()->create(['name' => 'First Term', 'order' => 1]);
    $term2 = Term::factory()->for($session)->create(['name' => 'Second Term', 'order' => 2]);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $armB = ClassArm::factory()->for($jss1)->create(['name' => 'B']);

    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $english = Subject::factory()->general()->create(['name' => 'English Language', 'code' => 'ENG']);
    $jss1->subjects()->attach([$math->id, $english->id]);

    $ca1Type = AssessmentType::factory()->test()->create(['name' => 'CA 1', 'slug' => 'ca-1']);
    $examType = AssessmentType::factory()->examination()->create(['name' => 'First Term Exam', 'slug' => 'first-term-exam']);

    $mathTestCbt = Cbt::factory()->create([
        'assessment_type_id' => $ca1Type->id,
        'academic_session_id' => $session->id,
        'term_id' => $term1->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Math CA 1',
    ]);

    $mathExamCbt = Cbt::factory()->create([
        'assessment_type_id' => $examType->id,
        'academic_session_id' => $session->id,
        'term_id' => $term1->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Math First Term Exam',
    ]);

    $englishTestTerm2Cbt = Cbt::factory()->create([
        'assessment_type_id' => $ca1Type->id,
        'academic_session_id' => $session->id,
        'term_id' => $term2->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $english->id,
        'title' => 'JSS 1 English Term 2 CA 1',
    ]);

    $studentA = Student::factory()->create(['fullname' => 'Student Arm A']);
    $studentB = Student::factory()->create(['fullname' => 'Student Arm B']);

    $mathTestArmAResult = Result::factory()->create([
        'cbt_id' => $mathTestCbt->id,
        'student_id' => $studentA->id,
        'class_arm_id' => $armA->id,
        'score' => 18,
        'total_marks' => 20,
        'percentage' => 90,
    ]);

    $mathTestArmBResult = Result::factory()->create([
        'cbt_id' => $mathTestCbt->id,
        'student_id' => $studentB->id,
        'class_arm_id' => $armB->id,
        'score' => 14,
        'total_marks' => 20,
        'percentage' => 70,
    ]);

    $mathExamResult = Result::factory()->create([
        'cbt_id' => $mathExamCbt->id,
        'student_id' => $studentA->id,
        'class_arm_id' => $armA->id,
        'score' => 54,
        'total_marks' => 60,
        'percentage' => 90,
    ]);

    $englishTestResult = Result::factory()->create([
        'cbt_id' => $englishTestTerm2Cbt->id,
        'student_id' => $studentA->id,
        'class_arm_id' => $armA->id,
        'score' => 15,
        'total_marks' => 20,
        'percentage' => 75,
    ]);

    $mathFirstTermTests = Result::query()
        ->forSession($session)
        ->forTerm($term1)
        ->forClass($jss1)
        ->forSubject($math)
        ->forCategory(AssessmentCategory::Test)
        ->pluck('id')
        ->all();

    expect($mathFirstTermTests)->toEqualCanonicalizing([$mathTestArmAResult->id, $mathTestArmBResult->id]);

    $armAOnlyTests = Result::query()
        ->forCategory(AssessmentCategory::Test)
        ->forClassArm($armA)
        ->forSubject($math)
        ->pluck('id')
        ->all();

    expect($armAOnlyTests)->toBe([$mathTestArmAResult->id]);

    $this->actingAs(User::factory()->create());

    Livewire::test(ListResults::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$mathTestArmAResult, $mathTestArmBResult, $mathExamResult, $englishTestResult])
        ->filterTable('category', AssessmentCategory::Test->value)
        ->filterTable('subject_id', $math->id)
        ->filterTable('term_id', $term1->id)
        ->assertCanSeeTableRecords([$mathTestArmAResult, $mathTestArmBResult])
        ->assertCanNotSeeTableRecords([$mathExamResult, $englishTestResult]);
});

test('csv exporter outputs accurate columns and respects filtered queries', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->active()->create(['name' => 'First Term']);
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics']);
    $jss1->subjects()->attach($math->id);

    $ca1 = AssessmentType::factory()->test()->create(['name' => 'CA 1', 'slug' => 'ca-1']);
    $cbt = Cbt::factory()->create([
        'assessment_type_id' => $ca1->id,
        'academic_session_id' => $session->id,
        'term_id' => $term->id,
        'school_class_id' => $jss1->id,
        'subject_id' => $math->id,
        'title' => 'JSS 1 Math CA 1',
    ]);

    $student = Student::factory()->create([
        'admission_number' => 'STU-2026-0042',
        'fullname' => 'Musa Ibrahim',
    ]);

    Result::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $student->id,
        'class_arm_id' => $armA->id,
        'score' => 17.50,
        'total_marks' => 20.00,
        'percentage' => 87.50,
        'correct_answers' => 7,
        'wrong_answers' => 1,
        'unanswered' => 0,
    ]);

    $csv = app(ResultCsvExportService::class)->toCsv(
        Result::query()->forCategory(AssessmentCategory::Test)
    );

    expect($csv)
        ->toContain('Admission Number')
        ->toContain('STU-2026-0042')
        ->toContain('Musa Ibrahim')
        ->toContain('JSS 1A')
        ->toContain('Test')
        ->toContain('CA 1')
        ->toContain('17.50')
        ->toContain('87.50');
});

test('admin can view result detail breakdown, student and assessment relation managers, and activity widget', function () {
    $this->actingAs(User::factory()->create());

    $result = Result::factory()->create([
        'score' => 16.00,
        'total_marks' => 20.00,
        'percentage' => 80.00,
    ]);

    Livewire::test(ViewResult::class, ['record' => $result->getRouteKey()])
        ->assertOk()
        ->assertSee($result->student->fullname);

    Livewire::test(StudentResultsRelationManager::class, [
        'ownerRecord' => $result->student,
        'pageClass' => EditStudent::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$result]);

    Livewire::test(CbtResultsRelationManager::class, [
        'ownerRecord' => $result->cbt,
        'pageClass' => EditCbt::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$result]);

    Livewire::test(AssessmentActivityWidget::class)
        ->assertOk()
        ->assertSee('Finalized Results');
});

test('guests cannot access Filament results pages', function () {
    $this->get('/admin/results')->assertRedirect('/admin/login');
});
