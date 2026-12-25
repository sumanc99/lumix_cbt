<?php

namespace App\Filament\Widgets;

use App\Enums\AssessmentStatus;
use App\Enums\AttemptStatus;
use App\Enums\StudentStatus;
use App\Models\Attempt;
use App\Models\Cbt;
use App\Models\Result;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssessmentActivityWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $activeTests = Cbt::query()->where('status', AssessmentStatus::Active->value)->tests()->count();
        $activeExams = Cbt::query()->where('status', AssessmentStatus::Active->value)->examinations()->count();
        $liveAttempts = Attempt::query()->where('status', AttemptStatus::InProgress->value)->count();
        $resultCount = Result::query()->count();
        $avgPercentage = $resultCount > 0 ? round((float) Result::query()->avg('percentage'), 1) : null;
        $activeStudents = Student::query()->where('status', StudentStatus::Active->value)->count();

        return [
            Stat::make('Active Assessments', (string) ($activeTests + $activeExams))
                ->description("{$activeTests} Tests • {$activeExams} Examinations")
                ->color(($activeTests + $activeExams) > 0 ? 'success' : 'gray'),
            Stat::make('Live Attempts', (string) $liveAttempts)
                ->description('Students currently taking CBT')
                ->color($liveAttempts > 0 ? 'warning' : 'gray'),
            Stat::make('Finalized Results', (string) $resultCount)
                ->description($avgPercentage !== null ? "Average score: {$avgPercentage}%" : 'No scored results yet'),
            Stat::make('Active Students', (string) $activeStudents)
                ->description('Eligible student records'),
        ];
    }
}
