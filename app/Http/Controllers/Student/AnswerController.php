<?php

namespace App\Http\Controllers\Student;

use App\Enums\AttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\AccessCode;
use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Option;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnswerController extends Controller
{
    public const EXPIRY_GRACE_SECONDS = 15;

    public function upsert(Request $request, Attempt $attempt): JsonResponse
    {
        /** @var AccessCode $accessCode */
        $accessCode = $request->attributes->get('cbt_access_code');

        abort_unless(
            $attempt->access_code_id === $accessCode->getKey() && $attempt->student_id === $accessCode->student_id,
            403
        );

        if ($attempt->status !== AttemptStatus::InProgress) {
            return response()->json([
                'message' => 'This attempt has already been submitted.',
            ], 422);
        }

        if ($attempt->isExpired(self::EXPIRY_GRACE_SECONDS)) {
            return response()->json([
                'message' => 'The time for this assessment has expired.',
                'expired' => true,
            ], 422);
        }

        $validated = $request->validate([
            'question_id' => ['required', 'integer'],
            'option_id' => ['nullable', 'integer'],
            'is_flagged' => ['sometimes', 'boolean'],
        ]);

        $questionId = (int) $validated['question_id'];
        $optionId = isset($validated['option_id']) ? (int) $validated['option_id'] : null;

        $questionBelongsToCbt = Question::query()
            ->whereKey($questionId)
            ->where('cbt_id', $attempt->cbt_id)
            ->exists();

        if (! $questionBelongsToCbt) {
            return response()->json([
                'message' => 'The selected question does not belong to this assessment.',
            ], 422);
        }

        if (is_array($attempt->question_order) && $attempt->question_order !== [] && ! in_array($questionId, $attempt->question_order, true)) {
            return response()->json([
                'message' => 'The selected question is not part of this attempt.',
            ], 422);
        }

        if ($optionId !== null) {
            $optionBelongsToQuestion = Option::query()
                ->whereKey($optionId)
                ->where('question_id', $questionId)
                ->exists();

            if (! $optionBelongsToQuestion) {
                return response()->json([
                    'message' => 'The selected option does not belong to the specified question.',
                ], 422);
            }
        }

        $attributes = [
            'option_id' => $optionId,
            'answered_at' => $optionId !== null ? now() : null,
        ];

        if (array_key_exists('is_flagged', $validated)) {
            $attributes['is_flagged'] = (bool) $validated['is_flagged'];
        }

        $answer = Answer::query()->updateOrCreate(
            [
                'attempt_id' => $attempt->getKey(),
                'question_id' => $questionId,
            ],
            $attributes
        );

        return response()->json([
            'saved' => true,
            'question_id' => $answer->question_id,
            'option_id' => $answer->option_id,
            'is_flagged' => (bool) $answer->is_flagged,
            'answered_at' => $answer->answered_at?->toIso8601String(),
            'remaining_seconds' => $attempt->remainingSeconds(),
        ]);
    }
}
