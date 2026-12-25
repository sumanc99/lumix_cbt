<?php

use App\Filament\Resources\AcademicSessions\Pages\CreateAcademicSession;
use App\Filament\Resources\AcademicSessions\Pages\EditAcademicSession;
use App\Filament\Resources\AcademicSessions\Pages\ListAcademicSessions;
use App\Filament\Resources\AcademicSessions\RelationManagers\TermsRelationManager;
use App\Filament\Resources\SchoolClasses\Pages\CreateSchoolClass;
use App\Filament\Resources\SchoolClasses\Pages\EditSchoolClass;
use App\Filament\Resources\SchoolClasses\Pages\ListSchoolClasses;
use App\Filament\Resources\SchoolClasses\RelationManagers\ClassArmsRelationManager;
use App\Filament\Resources\SchoolSections\Pages\CreateSchoolSection;
use App\Filament\Resources\SchoolSections\Pages\ListSchoolSections;
use App\Filament\Widgets\ActiveAcademicPeriodWidget;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('admin can list, create, and activate academic sessions in Filament', function () {
    $existing = AcademicSession::factory()->active()->create(['name' => '2025/2026']);

    Livewire::test(ListAcademicSessions::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$existing]);

    Livewire::test(CreateAcademicSession::class)
        ->fillForm([
            'name' => '2026/2027',
            'starts_at' => '2026-09-01',
            'ends_at' => '2027-07-31',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = AcademicSession::query()->where('name', '2026/2027')->firstOrFail();

    expect($created->is_active)->toBeTrue()
        ->and($existing->fresh()->is_active)->toBeFalse();
});

test('admin can manage terms within an academic session via relation manager', function () {
    $session = AcademicSession::factory()->create(['name' => '2026/2027']);
    $term = Term::factory()->for($session)->create(['name' => 'First Term', 'order' => 1]);

    Livewire::test(TermsRelationManager::class, [
        'ownerRecord' => $session,
        'pageClass' => EditAcademicSession::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$term]);
});

test('admin can list and create school sections in Filament', function () {
    Livewire::test(CreateSchoolSection::class)
        ->fillForm([
            'name' => 'Junior Secondary School',
            'code' => 'JSS',
            'order' => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $section = SchoolSection::query()->where('code', 'JSS')->firstOrFail();

    Livewire::test(ListSchoolSections::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$section]);
});

test('admin can create classes, configure progression, and view class arms in Filament', function () {
    $jss = SchoolSection::factory()->create(['name' => 'Junior Secondary School', 'code' => 'JSS', 'order' => 1]);
    $jss2 = SchoolClass::factory()->for($jss)->create(['name' => 'JSS 2', 'level_order' => 2]);

    Livewire::test(CreateSchoolClass::class)
        ->fillForm([
            'school_section_id' => $jss->id,
            'name' => 'JSS 1',
            'level_order' => 1,
            'is_terminal' => false,
            'next_class_id' => $jss2->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $jss1 = SchoolClass::query()->where('name', 'JSS 1')->firstOrFail();
    $armA = ClassArm::factory()->for($jss1)->create(['name' => 'A']);

    expect($jss1->next_class_id)->toBe($jss2->id);

    Livewire::test(ListSchoolClasses::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$jss1, $jss2]);

    Livewire::test(ClassArmsRelationManager::class, [
        'ownerRecord' => $jss1,
        'pageClass' => EditSchoolClass::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$armA]);

    Livewire::test(EditSchoolClass::class, ['record' => $jss2->getRouteKey()])
        ->fillForm([
            'next_class_id' => $jss1->id,
        ])
        ->call('save')
        ->assertHasFormErrors(['next_class_id']);
});

test('admin dashboard and active academic period widget render active session and term', function () {
    $session = AcademicSession::factory()->active()->create(['name' => '2026/2027']);
    Term::factory()->for($session)->active()->create(['name' => 'First Term', 'order' => 1]);

    $this->get('/admin')->assertOk();

    Livewire::test(ActiveAcademicPeriodWidget::class)
        ->assertOk()
        ->assertSee('2026/2027')
        ->assertSee('First Term');
});
