<?php

namespace App\Http\Controllers\Student;

use App\Actions\Assessment\SubmitAttemptAction;
use App\Enums\AttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\AccessCode;
use App\Models\Attempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubmissionController extends Controller
{
    public function store(Request $request, Attempt $attempt, SubmitAttemptAction $submitAttempt): RedirectResponse
    {
        /** @var AccessCode $accessCode */
        $accessCode = $request->attributes->get('cbt_access_code');

        abort_unless(
            $attempt->access_code_id === $accessCode->getKey() && $attempt->student_id === $accessCode->student_id,
            403
        );

        $autoSubmitted = $request->boolean('auto') || $attempt->isExpired();

        $submitAttempt->execute($attempt, autoSubmitted: $autoSubmitted);

        return redirect()->route('cbt.attempt.submitted', $attempt);
    }

    public function show(Request $request, Attempt $attempt): Response|RedirectResponse
    {
        /** @var AccessCode $accessCode */
        $accessCode = $request->attributes->get('cbt_access_code');

        abort_unless(
            $attempt->access_code_id === $accessCode->getKey() && $attempt->student_id === $accessCode->student_id,
            403
        );

        if ($attempt->status === AttemptStatus::InProgress) {
            return redirect()->route('cbt.attempt.take', $attempt);
        }

        $attempt->loadMissing([
            'cbt.assessmentType',
            'cbt.subject',
            'cbt.schoolClass',
            'cbt.classArm',
            'student',
            'result',
        ]);

        $cbt = $attempt->cbt;
        $result = $attempt->result;

        return Inertia::render('Student/AssessmentSubmitted', [
            'student' => [
                'fullname' => $attempt->student->fullname,
                'admission_number' => $attempt->student->admission_number,
            ],
            'assessment' => [
                'title' => $cbt->title,
                'type_name' => $cbt->assessmentType?->name,
                'category' => $cbt->assessmentType?->category?->label(),
                'subject' => $cbt->subject?->name,
                'show_result_immediately' => (bool) $cbt->show_result_immediately,
            ],
            'submission' => [
                'status' => $attempt->status->label(),
                'submitted_at' => $attempt->submitted_at?->toDayDateTimeString(),
                'answered_count' => $result !== null
                    ? ($result->correct_answers + $result->wrong_answers)
                    : $attempt->answers()->whereNotNull('option_id')->count(),
                'total_questions' => $result?->total_questions ?? $cbt->total_questions,
            ],
            'result' => ($cbt->show_result_immediately && $result !== null) ? [
                'score' => (float) $result->score,
                'total_marks' => (float) $result->total_marks,
                'percentage' => (float) $result->percentage,
                'correct_answers' => $result->correct_answers,
                'wrong_answers' => $result->wrong_answers,
                'unanswered' => $result->unanswered,
            ] : null,
        ]);
    }
}
