<?php

use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Subject;
use App\Models\SubjectCategory;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\SubjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('subject categories auto-generate slugs and support multi-category subjects without duplicating records', function () {
    $commercial = SubjectCategory::query()->create(['name' => 'Commercial']);
    $arts = SubjectCategory::query()->create(['name' => 'Arts']);

    $economics = Subject::factory()->create(['name' => 'Economics', 'code' => 'ECO']);
    $economics->categories()->attach([$commercial->id, $arts->id]);

    expect($commercial->slug)->toBe('commercial')
        ->and($arts->slug)->toBe('arts')
        ->and(Subject::query()->where('name', 'Economics')->count())->toBe(1)
        ->and($economics->categories->pluck('slug')->all())->toEqualCanonicalizing(['arts', 'commercial'])
        ->and($commercial->subjects->pluck('id')->all())->toContain($economics->id)
        ->and($arts->subjects->pluck('id')->all())->toContain($economics->id);
});

test('a single subject can be assigned across multiple classes and sections without duplication', function () {
    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $sss = SchoolSection::factory()->create(['name' => 'Senior Secondary School', 'code' => 'SSS']);

    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $sss1 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 1', 'level_order' => 4]);

    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $math->schoolClasses()->attach([
        $jss1->id => ['is_compulsory' => true],
        $sss1->id => ['is_compulsory' => true],
    ]);

    expect(Subject::query()->where('name', 'Mathematics')->count())->toBe(1)
        ->and($jss1->subjects->pluck('id')->all())->toBe([$math->id])
        ->and($sss1->subjects->pluck('id')->all())->toBe([$math->id])
        ->and((bool) $jss1->subjects->first()->pivot->is_compulsory)->toBeTrue();
});

test('marking a subject as general automatically detaches specialized categories', function () {
    $science = SubjectCategory::factory()->create(['name' => 'Science', 'slug' => 'science']);
    $subject = Subject::factory()->create(['name' => 'Civic Education', 'is_general' => false]);
    $subject->categories()->attach($science->id);

    expect($subject->categories()->count())->toBe(1);

    $subject->update(['is_general' => true]);

    expect($subject->fresh()->categories()->count())->toBe(0);
});

test('availableFor scope returns general and matching category subjects for a class while excluding inactive subjects', function () {
    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $sss = SchoolSection::factory()->create(['name' => 'Senior Secondary School', 'code' => 'SSS']);

    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $sss1 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 1', 'level_order' => 4]);

    $science = SubjectCategory::factory()->create(['name' => 'Science', 'slug' => 'science']);
    $arts = SubjectCategory::factory()->create(['name' => 'Arts', 'slug' => 'arts']);
    $commercial = SubjectCategory::factory()->create(['name' => 'Commercial', 'slug' => 'commercial']);

    $math = Subject::factory()->general()->create(['name' => 'Mathematics']);
    $physics = Subject::factory()->create(['name' => 'Physics']);
    $literature = Subject::factory()->create(['name' => 'Literature in English']);
    $economics = Subject::factory()->create(['name' => 'Economics']);
    $inactiveSubject = Subject::factory()->general()->inactive()->create(['name' => 'Archived Subject']);

    $physics->categories()->attach($science->id);
    $literature->categories()->attach($arts->id);
    $economics->categories()->attach([$commercial->id, $arts->id]);

    $jss1->subjects()->attach([$math->id]);
    $sss1->subjects()->attach([$math->id, $physics->id, $literature->id, $economics->id, $inactiveSubject->id]);

    expect(Subject::query()->availableFor($jss1)->pluck('name')->all())
        ->toBe(['Mathematics']);

    expect(Subject::query()->availableFor($sss1, $science)->pluck('name')->all())
        ->toEqualCanonicalizing(['Mathematics', 'Physics']);

    expect(Subject::query()->availableFor($sss1, $arts)->pluck('name')->all())
        ->toEqualCanonicalizing(['Mathematics', 'Literature in English', 'Economics']);

    expect(Subject::query()->availableFor($sss1, $commercial)->pluck('name')->all())
        ->toEqualCanonicalizing(['Mathematics', 'Economics']);
});

test('subject seeder populates categories, deduplicated subjects, and class assignments idempotently', function () {
    $this->seed(AcademicStructureSeeder::class);
    $this->seed(SubjectSeeder::class);
    $this->seed(SubjectSeeder::class);

    $sss1 = SchoolClass::query()->where('name', 'SSS 1')->firstOrFail();
    $science = SubjectCategory::query()->where('slug', 'science')->firstOrFail();
    $commercial = SubjectCategory::query()->where('slug', 'commercial')->firstOrFail();
    $economics = Subject::query()->where('code', 'ECO')->firstOrFail();

    expect(SubjectCategory::query()->count())->toBe(3)
        ->and(Subject::query()->count())->toBe(12)
        ->and($economics->categories()->count())->toBe(2)
        ->and(Subject::query()->availableFor($sss1, $science)->pluck('code')->all())
        ->toEqualCanonicalizing(['MTH', 'ENG', 'CIV', 'PHY', 'CHM', 'BIO'])
        ->and(Subject::query()->availableFor($sss1, $commercial)->pluck('code')->all())
        ->toEqualCanonicalizing(['MTH', 'ENG', 'CIV', 'ACC', 'COM', 'ECO', 'GOV']);
});
