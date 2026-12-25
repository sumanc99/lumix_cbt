<?php

use App\Filament\Resources\SchoolClasses\Pages\EditSchoolClass;
use App\Filament\Resources\SchoolClasses\RelationManagers\SubjectsRelationManager;
use App\Filament\Resources\SubjectCategories\Pages\CreateSubjectCategory;
use App\Filament\Resources\SubjectCategories\Pages\ListSubjectCategories;
use App\Filament\Resources\Subjects\Pages\CreateSubject;
use App\Filament\Resources\Subjects\Pages\ListSubjects;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('admin can create and list subject categories in Filament', function () {
    Livewire::test(CreateSubjectCategory::class)
        ->fillForm([
            'name' => 'Science',
            'slug' => 'science',
            'description' => 'Science subjects',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $category = SubjectCategory::query()->where('slug', 'science')->firstOrFail();

    Livewire::test(ListSubjectCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$category]);
});

test('admin can create multi-category subjects and assign classes in Filament', function () {
    $commercial = SubjectCategory::factory()->create(['name' => 'Commercial', 'slug' => 'commercial']);
    $arts = SubjectCategory::factory()->create(['name' => 'Arts', 'slug' => 'arts']);
    $sss = SchoolSection::factory()->create(['name' => 'Senior Secondary School', 'code' => 'SSS']);
    $sss1 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 1', 'level_order' => 4]);
    $sss2 = SchoolClass::factory()->for($sss)->create(['name' => 'SSS 2', 'level_order' => 5]);

    Livewire::test(CreateSubject::class)
        ->fillForm([
            'name' => 'Economics',
            'code' => 'ECO',
            'is_general' => false,
            'categories' => [$commercial->id, $arts->id],
            'schoolClasses' => [$sss1->id, $sss2->id],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $subject = Subject::query()->where('code', 'ECO')->firstOrFail();

    expect($subject->categories->pluck('id')->all())->toEqualCanonicalizing([$commercial->id, $arts->id])
        ->and($subject->schoolClasses->pluck('id')->all())->toEqualCanonicalizing([$sss1->id, $sss2->id]);

    Livewire::test(ListSubjects::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$subject]);
});

test('admin can view and manage assigned subjects on a school class via relation manager', function () {
    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS']);
    $jss1 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 1', 'level_order' => 1]);
    $math = Subject::factory()->general()->create(['name' => 'Mathematics', 'code' => 'MTH']);
    $jss1->subjects()->attach($math->id, ['is_compulsory' => true]);

    Livewire::test(SubjectsRelationManager::class, [
        'ownerRecord' => $jss1,
        'pageClass' => EditSchoolClass::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$math]);
});
