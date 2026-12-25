<?php

namespace App\Console\Commands;

use App\Actions\Assessment\SubmitAttemptAction;
use App\Enums\AttemptStatus;
use App\Http\Controllers\Student\AnswerController;
use App\Models\Attempt;
use Illuminate\Console\Command;

class CloseExpiredAttemptsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cbt:close-expired-attempts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically submit and score in-progress CBT attempts whose deadline has passed';

    /**
     * Execute the console command.
     */
    public function handle(SubmitAttemptAction $submitAttempt): int
    {
        $cutoff = now()->subSeconds(AnswerController::EXPIRY_GRACE_SECONDS);
        $closedCount = 0;

        Attempt::query()
            ->where('status', AttemptStatus::InProgress->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $cutoff)
            ->chunkById(100, function ($attempts) use ($submitAttempt, &$closedCount): void {
                foreach ($attempts as $attempt) {
                    $submitAttempt->execute($attempt, autoSubmitted: true);
                    $closedCount++;
                }
            });

        $this->info("Auto-submitted {$closedCount} expired attempt(s).");

        return self::SUCCESS;
    }
}
