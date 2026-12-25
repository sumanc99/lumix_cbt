<?php

use App\Filament\Resources\Cbts\Pages\EditCbt;
use App\Filament\Resources\Cbts\RelationManagers\QuestionsRelationManager;
use App\Models\Cbt;
use App\Models\Option;
use App\Models\Question;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('admin can list questions and create an MCQ with options in QuestionsRelationManager', function () {
    $cbt = Cbt::factory()->draft()->create([
        'total_questions' => 5,
        'total_marks' => 10,
    ]);

    $existing = Question::factory()->for($cbt)->create(['question' => 'Existing question?', 'mark' => 2]);
    Option::factory()->for($existing)->correct()->create(['option_text' => 'True']);
    Option::factory()->for($existing)->create(['option_text' => 'False']);

    Livewire::test(QuestionsRelationManager::class, [
        'ownerRecord' => $cbt,
        'pageClass' => EditCbt::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$existing])
        ->callAction(TestAction::make('create')->table(), data: [
            'question' => 'Which planet is known as the Red Planet?',
            'mark' => 2.5,
            'position' => 2,
            'options' => [
                ['option_text' => 'Earth', 'is_correct' => false],
                ['option_text' => 'Mars', 'is_correct' => true],
                ['option_text' => 'Jupiter', 'is_correct' => false],
            ],
        ])
        ->assertHasNoActionErrors();

    $created = Question::query()->where('question', 'Which planet is known as the Red Planet?')->firstOrFail();

    expect((float) $created->mark)->toBe(2.5)
        ->and($created->options()->count())->toBe(3)
        ->and($created->correctOption?->option_text)->toBe('Mars');
});

test('QuestionsRelationManager rejects questions without exactly one correct answer', function () {
    $cbt = Cbt::factory()->draft()->create();

    Livewire::test(QuestionsRelationManager::class, [
        'ownerRecord' => $cbt,
        'pageClass' => EditCbt::class,
    ])
        ->callAction(TestAction::make('create')->table(), data: [
            'question' => 'Broken question?',
            'mark' => 1,
            'position' => 1,
            'options' => [
                ['option_text' => 'Option A', 'is_correct' => true],
                ['option_text' => 'Option B', 'is_correct' => true],
            ],
        ])
        ->assertHasActionErrors(['options']);
});

test('QuestionsRelationManager hides create action when assessment is active', function () {
    $cbt = Cbt::factory()->active()->create();
    $question = Question::factory()->for($cbt)->create();
    Option::factory()->for($question)->correct()->create();

    Livewire::test(QuestionsRelationManager::class, [
        'ownerRecord' => $cbt,
        'pageClass' => EditCbt::class,
    ])
        ->assertOk()
        ->assertActionHidden(TestAction::make('create')->table());
});
