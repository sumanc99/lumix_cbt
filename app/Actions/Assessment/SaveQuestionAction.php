<?php

namespace App\Actions\Assessment;

use App\Models\Cbt;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveQuestionAction
{
    /**
     * Persist a multiple-choice question and its answer options inside a transaction.
     *
     * @param  array{question: string, mark: int|float|string, type?: string, image_path?: ?string, position?: int, explanation?: ?string}  $questionData
     * @param  list<array{option_text: string, is_correct?: bool, image_path?: ?string}>  $optionsData
     */
    public function execute(Cbt $cbt, array $questionData, array $optionsData, ?Question $question = null): Question
    {
        if (! $cbt->canModifyQuestions()) {
            throw ValidationException::withMessages([
                'cbt_id' => 'Questions cannot be modified once an assessment is active, completed, closed, or has student attempts.',
            ]);
        }

        $mark = (float) ($questionData['mark'] ?? 0);

        if ($mark <= 0) {
            throw ValidationException::withMessages([
                'mark' => 'Question mark must be greater than zero.',
            ]);
        }

        if (count($optionsData) < 2) {
            throw ValidationException::withMessages([
                'options' => 'A multiple-choice question must have at least 2 answer options.',
            ]);
        }

        $correctCount = collect($optionsData)
            ->filter(fn (array $option): bool => (bool) ($option['is_correct'] ?? false))
            ->count();

        if ($correctCount !== 1) {
            throw ValidationException::withMessages([
                'options' => 'Exactly one answer option must be marked as the correct answer.',
            ]);
        }

        return DB::transaction(function () use ($cbt, $questionData, $optionsData, $question, $mark): Question {
            $position = $questionData['position']
                ?? $question?->position
                ?? ((int) $cbt->questions()->max('position') + 1);

            $attributes = [
                'cbt_id' => $cbt->getKey(),
                'question' => trim($questionData['question']),
                'image_path' => $questionData['image_path'] ?? null,
                'type' => $questionData['type'] ?? 'mcq',
                'mark' => $mark,
                'position' => $position,
                'explanation' => $questionData['explanation'] ?? null,
            ];

            if ($question !== null) {
                $question->update($attributes);
                $question->options()->delete();
            } else {
                $question = $cbt->questions()->create($attributes);
            }

            foreach (array_values($optionsData) as $index => $optionData) {
                $question->options()->create([
                    'option_text' => trim($optionData['option_text']),
                    'image_path' => $optionData['image_path'] ?? null,
                    'is_correct' => (bool) ($optionData['is_correct'] ?? false),
                    'position' => $index + 1,
                ]);
            }

            return $question->load('options');
        });
    }
}
