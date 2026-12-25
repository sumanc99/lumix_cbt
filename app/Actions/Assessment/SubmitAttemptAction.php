<?php

namespace App\Actions\Assessment;

use App\Enums\AttemptStatus;
use App\Models\Attempt;
use App\Models\Result;
use App\Models\StudentEnrollment;
use App\Services\ScoreAttemptService;
use Illuminate\Support\Facades\DB;

class SubmitAttemptAction
{
    public function __construct(
        protected ScoreAttemptService $scoreAttemptService,
    ) {}

    /**
     * Submit and automatically score an attempt idempotently inside a locked database transaction.
     */
    public function execute(Attempt $attempt, bool $autoSubmitted = false): Result
    {
        return DB::transaction(function () use ($attempt, $autoSubmitted): Result {
            $lockedAttempt = Attempt::query()
                ->with(['cbt', 'result'])
                ->lockForUpdate()
                ->findOrFail($attempt->getKey());

            if ($lockedAttempt->result !== null) {
                return $lockedAttempt->result;
            }

            $submittedAt = now();

            $lockedAttempt->update([
                'status' => $autoSubmitted ? AttemptStatus::AutoSubmitted : AttemptStatus::Submitted,
                'submitted_at' => $lockedAttempt->submitted_at ?? $submittedAt,
            ]);

            $summary = $this->scoreAttemptService->score($lockedAttempt);

            $enrollmentArmId = StudentEnrollment::query()
                ->where('student_id', $lockedAttempt->student_id)
                ->where('academic_session_id', $lockedAttempt->cbt->academic_session_id)
                ->value('class_arm_id');

            return Result::query()->create([
                'cbt_id' => $lockedAttempt->cbt_id,
                'student_id' => $lockedAttempt->student_id,
                'attempt_id' => $lockedAttempt->getKey(),
                'class_arm_id' => $enrollmentArmId ?? $lockedAttempt->cbt->class_arm_id,
                'score' => $summary['score'],
                'total_marks' => $summary['total_marks'],
                'percentage' => $summary['percentage'],
                'total_questions' => $summary['total_questions'],
                'correct_answers' => $summary['correct_answers'],
                'wrong_answers' => $summary['wrong_answers'],
                'unanswered' => $summary['unanswered'],
                'finalized_at' => $submittedAt,
            ]);
        });
    }
}
