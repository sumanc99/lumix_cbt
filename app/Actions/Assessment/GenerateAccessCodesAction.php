<?php

namespace App\Actions\Assessment;

use App\Enums\AccessCodeStatus;
use App\Models\AccessCode;
use App\Models\Cbt;
use App\Services\AssessmentEligibilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateAccessCodesAction
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        protected AssessmentEligibilityService $eligibilityService,
    ) {}

    /**
     * Generate unique access codes for all eligible students of the given assessment.
     *
     * @return array{created: int, skipped: int}
     */
    public function execute(Cbt $cbt): array
    {
        $eligibleStudentIds = $this->eligibilityService
            ->eligibleStudentsQuery($cbt)
            ->pluck('id');

        $existingStudentIds = $cbt->accessCode()
            ->pluck('student_id')
            ->flip();

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($cbt, $eligibleStudentIds, $existingStudentIds, &$created, &$skipped): void {
            foreach ($eligibleStudentIds as $studentId) {
                if ($existingStudentIds->has($studentId)) {
                    $skipped++;

                    continue;
                }

                AccessCode::query()->create([
                    'cbt_id' => $cbt->getKey(),
                    'student_id' => $studentId,
                    'code' => $this->generateUniqueCode(),
                    'status' => AccessCodeStatus::Active,
                    'expires_at' => $cbt->ends_at,
                ]);

                $created++;
            }
        });

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    public function regenerate(AccessCode $accessCode): AccessCode
    {
        if ($accessCode->status === AccessCodeStatus::Used) {
            throw ValidationException::withMessages([
                'code' => 'Cannot regenerate an access code that has already been used.',
            ]);
        }

        $accessCode->update([
            'code' => $this->generateUniqueCode(),
            'status' => AccessCodeStatus::Active,
            'expires_at' => $accessCode->cbt?->ends_at,
        ]);

        return $accessCode->fresh();
    }

    public function generateUniqueCode(int $length = 8): string
    {
        $alphabetLength = strlen(self::ALPHABET);

        do {
            $code = '';

            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, $alphabetLength - 1)];
            }
        } while (AccessCode::query()->where('code', $code)->exists());

        return $code;
    }
}
