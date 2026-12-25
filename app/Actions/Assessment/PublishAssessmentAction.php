<?php

namespace App\Actions\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Cbt;
use Illuminate\Validation\ValidationException;

class PublishAssessmentAction
{
    /**
     * Return a list of readiness errors preventing publishing or activation.
     *
     * @return list<string>
     */
    public function validateReadiness(Cbt $cbt): array
    {
        $errors = [];

        $questions = $cbt->questions()->with('options')->get();
        $questionCount = $questions->count();

        if ($questionCount === 0) {
            $errors[] = 'Assessment must have at least one question before publishing.';
        } elseif ($questionCount < $cbt->total_questions) {
            $errors[] = "Assessment requires {$cbt->total_questions} questions, but only {$questionCount} have been added.";
        }

        $invalidOptionQuestions = 0;

        foreach ($questions as $question) {
            $optionCount = $question->options->count();
            $correctCount = $question->options->where('is_correct', true)->count();

            if ($optionCount < 2 || $correctCount !== 1) {
                $invalidOptionQuestions++;
            }
        }

        if ($invalidOptionQuestions > 0) {
            $errors[] = "{$invalidOptionQuestions} question(s) are missing at least 2 options or exactly 1 correct answer.";
        }

        $marksSum = round((float) $questions->sum('mark'), 2);
        $expectedMarks = round((float) $cbt->total_marks, 2);

        if ($questionCount > 0 && abs($marksSum - $expectedMarks) > 0.01) {
            $errors[] = "Sum of question marks ({$marksSum}) must match total marks ({$expectedMarks}).";
        }

        return $errors;
    }

    public function publish(Cbt $cbt): void
    {
        $this->assertReady($cbt);
        $cbt->transitionTo(AssessmentStatus::Published);
    }

    public function activate(Cbt $cbt): void
    {
        $this->assertReady($cbt);

        if ($cbt->status === AssessmentStatus::Draft) {
            $cbt->transitionTo(AssessmentStatus::Published);
        }

        $cbt->transitionTo(AssessmentStatus::Active);
    }

    public function complete(Cbt $cbt): void
    {
        $cbt->transitionTo(AssessmentStatus::Completed);
    }

    public function close(Cbt $cbt): void
    {
        $cbt->transitionTo(AssessmentStatus::Closed);
    }

    protected function assertReady(Cbt $cbt): void
    {
        $errors = $this->validateReadiness($cbt);

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'status' => $errors,
            ]);
        }
    }
}
