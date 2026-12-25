<?php

namespace App\Http\Controllers\Student;

use App\Actions\Assessment\StartAttemptAction;
use App\Http\Controllers\Controller;
use App\Models\AccessCode;
use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Option;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function start(Request $request, StartAttemptAction $startAttempt): RedirectResponse
    {
        /** @var AccessCode $accessCode */
        $accessCode = $request->attributes->get('cbt_access_code');

        $attempt = $startAttempt->execute(
            accessCode: $accessCode,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()->route('cbt.attempt.take', $attempt);
    }

    public function take(Request $request, Attempt $attempt): Response|RedirectResponse
    {
        /** @var AccessCode $accessCode */
        $accessCode = $request->attributes->get('cbt_access_code');

        abort_unless(
            $attempt->access_code_id === $accessCode->getKey() && $attempt->student_id === $accessCode->student_id,
            403
        );

        if ($attempt->status->isFinished()) {
            return redirect()->route('cbt.attempt.submitted', $attempt);
        }

        $attempt->loadMissing([
            'cbt.assessmentType',
            'cbt.subject',
            'cbt.schoolClass',
            'cbt.classArm',
            'student.currentEnrollment.classArm.schoolClass',
            'answers',
        ]);

        $cbt = $attempt->cbt;
        $student = $attempt->student;

        $questionIds = $attempt->question_order;

        if (! is_array($questionIds) || $questionIds === []) {
            $questionIds = $cbt->questions()->pluck('id')->all();
        }

        $questionsById = Question::query()
            ->with('options')
            ->where('cbt_id', $cbt->getKey())
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        $orderedQuestions = collect($questionIds)
            ->map(fn (int $id): ?Question => $questionsById->get($id))
            ->filter()
            ->values()
            ->map(function (Question $question, int $index) use ($attempt, $cbt): array {
                $options = $question->options;

                if ($cbt->shuffle_options) {
                    $options = $options
                        ->sortBy(fn (Option $option): int => crc32("{$attempt->id}-{$question->id}-{$option->id}"))
                        ->values();
                }

                return [
                    'id' => $question->id,
                    'number' => $index + 1,
                    'question' => $question->question,
                    'image_url' => $question->image_path ? Storage::disk('public')->url($question->image_path) : null,
                    'mark' => (float) $question->mark,
                    'options' => $options->map(fn (Option $option): array => [
                        'id' => $option->id,
                        'option_text' => $option->option_text,
                        'image_url' => $option->image_path ? Storage::disk('public')->url($option->image_path) : null,
                    ])->values()->all(),
                ];
            })
            ->all();

        $savedAnswers = $attempt->answers
            ->mapWithKeys(fn (Answer $answer): array => [
                (string) $answer->question_id => [
                    'option_id' => $answer->option_id,
                    'is_flagged' => (bool) $answer->is_flagged,
                ],
            ])
            ->all();

        return Inertia::render('Student/AssessmentRunner', [
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status->value,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'expires_at' => $attempt->expires_at?->toIso8601String(),
                'remaining_seconds' => $attempt->remainingSeconds(),
            ],
            'student' => [
                'fullname' => $student->fullname,
                'admission_number' => $student->admission_number,
                'class_name' => $student->currentEnrollment?->classArm?->full_name
                    ?? $cbt->classArm?->full_name
                    ?? $cbt->schoolClass?->name,
            ],
            'assessment' => [
                'id' => $cbt->id,
                'title' => $cbt->title,
                'type_name' => $cbt->assessmentType?->name,
                'category' => $cbt->assessmentType?->category?->label(),
                'subject' => $cbt->subject?->name,
                'duration' => $cbt->duration,
                'total_marks' => (float) $cbt->total_marks,
            ],
            'questions' => $orderedQuestions,
            'answers' => $savedAnswers,
        ]);
    }
}
