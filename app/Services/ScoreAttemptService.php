<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Question;

class ScoreAttemptService
{
    /**
     * Calculate an immutable server-side score summary for the given attempt.
     *
     * @return array{
     *     score: float,
     *     total_marks: float,
     *     percentage: float,
     *     total_questions: int,
     *     correct_answers: int,
     *     wrong_answers: int,
     *     unanswered: int
     * }
     */
    public function score(Attempt $attempt): array
    {
        $attempt->loadMissing(['cbt', 'answers.option']);

        $questionIds = $attempt->question_order;

        if (! is_array($questionIds) || $questionIds === []) {
            $questionIds = $attempt->cbt->questions()->pluck('id')->all();
        }

        $questions = Question::query()
            ->where('cbt_id', $attempt->cbt_id)
            ->whereIn('id', $questionIds)
            ->get(['id', 'mark']);

        $answersByQuestionId = $attempt->answers->keyBy('question_id');

        $score = 0.0;
        $totalMarks = 0.0;
        $correctAnswers = 0;
        $wrongAnswers = 0;
        $unanswered = 0;

        foreach ($questions as $question) {
            $questionMark = (float) $question->mark;
            $totalMarks += $questionMark;

            $answer = $answersByQuestionId->get($question->id);

            if ($answer === null || $answer->option_id === null) {
                $unanswered++;

                continue;
            }

            $option = $answer->option;

            if ($option !== null && $option->question_id === $question->id && $option->is_correct) {
                $correctAnswers++;
                $score += $questionMark;
            } else {
                $wrongAnswers++;
            }
        }

        $totalMarks = round($totalMarks > 0 ? $totalMarks : (float) $attempt->cbt->total_marks, 2);
        $score = round($score, 2);
        $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : 0.0;

        return [
            'score' => $score,
            'total_marks' => $totalMarks,
            'percentage' => $percentage,
            'total_questions' => $questions->count(),
            'correct_answers' => $correctAnswers,
            'wrong_answers' => $wrongAnswers,
            'unanswered' => $unanswered,
        ];
    }
}
