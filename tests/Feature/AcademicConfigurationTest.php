<?php

use App\Models\AcademicSession;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Option;
use App\Models\Question;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Term;
use Database\Seeders\AcademicStructureSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('activating an academic session deactivates other sessions and their active terms', function () {
    $oldSession = AcademicSession::factory()->active()->create(['name' => '2025/2026']);
    $oldTerm = Term::factory()->for($oldSession)->active()->create(['name' => 'Third Term', 'order' => 3]);
    $newSession = AcademicSession::factory()->create(['name' => '2026/2027']);

    $newSession->activate();

    expect($newSession->fresh()->is_active)->toBeTrue()
        ->and($oldSession->fresh()->is_active)->toBeFalse()
        ->and($oldTerm->fresh()->is_active)->toBeFalse()
        ->and(AcademicSession::current()?->id)->toBe($newSession->id);
});

test('activating a term activates its parent session and deactivates all other terms', function () {
    $sessionA = AcademicSession::factory()->active()->create(['name' => '2025/2026']);
    $termA = Term::factory()->for($sessionA)->active()->create(['name' => 'First Term', 'order' => 1]);

    $sessionB = AcademicSession::factory()->create(['name' => '2026/2027']);
    $termB = Term::factory()->for($sessionB)->create(['name' => 'First Term', 'order' => 1]);

    $termB->activate();

    expect($termB->fresh()->is_active)->toBeTrue()
        ->and($termA->fresh()->is_active)->toBeFalse()
        ->and($sessionB->fresh()->is_active)->toBeTrue()
        ->and($sessionA->fresh()->is_active)->toBeFalse()
        ->and(Term::current()?->id)->toBe($termB->id);
});

test('term names are unique per academic session but reusable across sessions', function () {
    $sessionA = AcademicSession::factory()->create(['name' => '2025/2026']);
    $sessionB = AcademicSession::factory()->create(['name' => '2026/2027']);

    Term::factory()->for($sessionA)->create(['name' => 'First Term']);
    Term::factory()->for($sessionB)->create(['name' => 'First Term']);

    expect(fn () => Term::factory()->for($sessionA)->create(['name' => 'First Term']))
        ->toThrow(QueryException::class);
});

test('school sections, classes, and class arms preserve distinct levels and formatted display names', function () {
    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS', 'order' => 1]);
    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1]);

    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);
    $armGold = ClassArm::factory()->for($jss1)->create(['name' => 'Gold']);

    expect($jss->schoolClasses)->toHaveCount(1)
        ->and($jss1->classArms)->toHaveCount(2)
        ->and($armA->full_name)->toBe('JSS 1A')
        ->and($armGold->full_name)->toBe('JSS 1 Gold');

    expect(fn () => ClassArm::factory()->for($jss1)->create(['name' => 'A']))
        ->toThrow(QueryException::class);
});

test('class progression path resolves dynamically across JSS and SSS', function () {
    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS', 'order' => 1]);
    $sss = SchoolSection::factory()->create(['name' => 'Senior Secondary School', 'code' => 'SSS', 'order' => 2]);

    $sss3 = SchoolClass::factory()->for($sss)->terminal()->create(['name' => 'SSS 3', 'level_order' => 6]);
    $sss2 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 2', 'level_order' => 5, 'next_class_id' => $sss3->id]);
    $sss1 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 1', 'level_order' => 4, 'next_class_id' => $sss2->id]);
    $jss3 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 3', 'level_order' => 3, 'next_class_id' => $sss1->id]);
    $jss2 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 2', 'level_order' => 2, 'next_class_id' => $jss3->id]);
    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1, 'next_class_id' => $jss2->id]);

    expect($jss1->progressionPath())->toBe([
        'JSS 1',
        'JSS 2',
        'JSS 3',
        'SSS 1',
        'SSS 2',
        'SSS 3',
    ]);
});

test('class progression rejects self-reference, circular chains, and next class on terminal classes', function () {
    $section = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $jss2 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 2', 'level_order' => 2]);
    $jss3 = SchoolClass::factory()->for($section)->create(['name' => 'JSS 3', 'level_order' => 3]);

    $jss1->update(['next_class_id' => $jss2->id]);
    $jss2->update(['next_class_id' => $jss3->id]);

    expect(fn () => $jss1->update(['next_class_id' => $jss1->id]))
        ->toThrow(ValidationException::class);

    expect(fn () => $jss3->update(['next_class_id' => $jss1->id]))
        ->toThrow(ValidationException::class);

    expect(fn () => $jss3->update(['is_terminal' => true, 'next_class_id' => $jss2->id]))
        ->toThrow(ValidationException::class);
});

test('academic structure seeder populates standard JSS and SSS structure idempotently', function () {
    $this->seed(AcademicStructureSeeder::class);
    $this->seed(AcademicStructureSeeder::class);

    expect(AcademicSession::query()->count())->toBe(1)
        ->and(AcademicSession::current()?->name)->toBe('2026/2027')
        ->and(Term::current()?->name)->toBe('First Term')
        ->and(SchoolSection::query()->count())->toBe(2)
        ->and(SchoolClass::query()->count())->toBe(6)
        ->and(SchoolClass::query()->where('name', 'JSS 1')->firstOrFail()->progressionPath())
        ->toBe(['JSS 1', 'JSS 2', 'JSS 3', 'SSS 1', 'SSS 2', 'SSS 3']);
});

test('cleaned migrations support decimal marks and enforce unique attempt results', function () {
    $cbt = Cbt::factory()->create(['total_marks' => 15.50]);
    $question = Question::factory()->for($cbt)->create(['mark' => 0.50]);
    Option::factory()->for($question)->create();

    $attempt = Attempt::factory()->for($cbt)->create();
    $result = Result::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $attempt->student_id,
        'attempt_id' => $attempt->id,
        'score' => 12.50,
    ]);

    expect((float) $cbt->fresh()->total_marks)->toBe(15.5)
        ->and((float) $question->fresh()->mark)->toBe(0.5)
        ->and((float) $result->fresh()->score)->toBe(12.5);

    expect(fn () => Result::factory()->create([
        'cbt_id' => $cbt->id,
        'student_id' => $attempt->student_id,
        'attempt_id' => $attempt->id,
        'score' => 10.00,
    ]))->toThrow(QueryException::class);
});
