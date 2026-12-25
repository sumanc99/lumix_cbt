<?php

use App\Actions\Assessment\SaveQuestionAction;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\Option;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('save question action creates an MCQ with ordered options, decimal mark, and optional image path', function () {
    $cbt = Cbt::factory()->draft()->create(['total_questions' => 5, 'total_marks' => 10]);

    $question = app(SaveQuestionAction::class)->execute(
        cbt: $cbt,
        questionData: [
            'question' => 'What is 3 / 2?',
            'mark' => 1.5,
            'image_path' => 'questions/diagram.png',
            'explanation' => '3 divided by 2 equals 1.5.',
        ],
        optionsData: [
            ['option_text' => '1.0', 'is_correct' => false],
            ['option_text' => '1.5', 'is_correct' => true],
            ['option_text' => '2.0', 'is_correct' => false],
            ['option_text' => '2.5', 'is_correct' => false],
        ]
    );

    expect($question->cbt_id)->toBe($cbt->id)
        ->and((float) $question->mark)->toBe(1.5)
        ->and($question->image_path)->toBe('questions/diagram.png')
        ->and($question->position)->toBe(1)
        ->and($question->options)->toHaveCount(4)
        ->and($question->options->pluck('position')->all())->toBe([1, 2, 3, 4])
        ->and($question->correctOption?->option_text)->toBe('1.5');
});

test('save question action rejects fewer than 2 options, zero correct options, multiple correct options, or non-positive marks', function () {
    $cbt = Cbt::factory()->draft()->create();
    $action = app(SaveQuestionAction::class);

    expect(fn () => $action->execute($cbt, ['question' => 'Q1?', 'mark' => 1], [
        ['option_text' => 'Only one', 'is_correct' => true],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($cbt, ['question' => 'Q2?', 'mark' => 1], [
        ['option_text' => 'A', 'is_correct' => false],
        ['option_text' => 'B', 'is_correct' => false],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($cbt, ['question' => 'Q3?', 'mark' => 1], [
        ['option_text' => 'A', 'is_correct' => true],
        ['option_text' => 'B', 'is_correct' => true],
    ]))->toThrow(ValidationException::class);

    expect(fn () => $action->execute($cbt, ['question' => 'Q4?', 'mark' => 0], [
        ['option_text' => 'A', 'is_correct' => true],
        ['option_text' => 'B', 'is_correct' => false],
    ]))->toThrow(ValidationException::class);
});

test('questions are locked when assessment is active or already has student attempts', function () {
    $user = User::factory()->create();
    $action = app(SaveQuestionAction::class);

    $activeCbt = Cbt::factory()->active()->create();
    $activeQuestion = Question::factory()->for($activeCbt)->create();
    Option::factory()->for($activeQuestion)->correct()->create();

    expect($activeCbt->canModifyQuestions())->toBeFalse()
        ->and($user->can('update', $activeQuestion))->toBeFalse()
        ->and($user->can('delete', $activeQuestion))->toBeFalse();

    expect(fn () => $action->execute($activeCbt, ['question' => 'Late Q?', 'mark' => 1], [
        ['option_text' => 'A', 'is_correct' => true],
        ['option_text' => 'B', 'is_correct' => false],
    ]))->toThrow(ValidationException::class);

    $attemptedCbt = Cbt::factory()->published()->create();
    $attemptedQuestion = Question::factory()->for($attemptedCbt)->create();
    Attempt::factory()->for($attemptedCbt)->create();

    expect($attemptedCbt->canModifyQuestions())->toBeFalse()
        ->and($user->can('update', $attemptedQuestion))->toBeFalse()
        ->and($user->can('delete', $attemptedQuestion))->toBeFalse();
});
