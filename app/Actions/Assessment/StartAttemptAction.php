<?php

namespace App\Actions\Assessment;

use App\Enums\AccessCodeStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AttemptStatus;
use App\Models\AccessCode;
use App\Models\Attempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartAttemptAction
{
    /**
     * Start a new attempt or resume an existing unexpired in-progress attempt for the verified access code.
     */
    public function execute(AccessCode $accessCode, ?string $ipAddress = null, ?string $userAgent = null): Attempt
    {
        return DB::transaction(function () use ($accessCode, $ipAddress, $userAgent): Attempt {
            $lockedCode = AccessCode::query()
                ->with('cbt')
                ->lockForUpdate()
                ->findOrFail($accessCode->getKey());

            $cbt = $lockedCode->cbt;

            if ($cbt === null || $cbt->status !== AssessmentStatus::Active) {
                throw ValidationException::withMessages([
                    'access_code' => 'This assessment is no longer active.',
                ]);
            }

            if ($cbt->starts_at !== null && now()->lessThan($cbt->starts_at)) {
                throw ValidationException::withMessages([
                    'access_code' => 'This assessment has not started yet.',
                ]);
            }

            if ($cbt->ends_at !== null && now()->greaterThan($cbt->ends_at)) {
                throw ValidationException::withMessages([
                    'access_code' => 'The time window for this assessment has ended.',
                ]);
            }

            $existingAttempt = Attempt::query()
                ->lockForUpdate()
                ->where('access_code_id', $lockedCode->getKey())
                ->latest('id')
                ->first();

            if ($existingAttempt !== null) {
                if ($existingAttempt->status === AttemptStatus::InProgress && ! $existingAttempt->isExpired()) {
                    return $existingAttempt;
                }

                throw ValidationException::withMessages([
                    'access_code' => 'This assessment attempt has already ended.',
                ]);
            }

            if ($lockedCode->status !== AccessCodeStatus::Active) {
                throw ValidationException::withMessages([
                    'access_code' => 'This access code is no longer active.',
                ]);
            }

            $questionIds = $cbt->questions()->pluck('id')->all();

            if ($questionIds === []) {
                throw ValidationException::withMessages([
                    'access_code' => 'This assessment has no questions configured.',
                ]);
            }

            if ($cbt->shuffle_questions) {
                shuffle($questionIds);
            }

            $questionOrder = array_values(array_slice($questionIds, 0, $cbt->total_questions));

            $startedAt = now();
            $durationDeadline = $startedAt->copy()->addMinutes($cbt->duration);
            $expiresAt = ($cbt->ends_at !== null && $cbt->ends_at->lessThan($durationDeadline))
                ? $cbt->ends_at->copy()
                : $durationDeadline;

            $attempt = Attempt::query()->create([
                'cbt_id' => $cbt->getKey(),
                'student_id' => $lockedCode->student_id,
                'access_code_id' => $lockedCode->getKey(),
                'status' => AttemptStatus::InProgress,
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'question_order' => $questionOrder,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            $lockedCode->update([
                'status' => AccessCodeStatus::Used,
                'used_at' => $startedAt,
            ]);

            return $attempt;
        });
    }
}
