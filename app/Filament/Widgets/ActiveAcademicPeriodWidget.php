<?php

namespace App\Filament\Widgets;

use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Term;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ActiveAcademicPeriodWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $activeSession = AcademicSession::current();
        $activeTerm = Term::current();
        $sectionCount = SchoolSection::query()->count();
        $classCount = SchoolClass::query()->count();
        $activeArmCount = ClassArm::query()->where('is_active', true)->count();

        return [
            Stat::make('Active Session', $activeSession?->name ?? 'Not Set')
                ->description($activeSession ? 'Current academic session' : 'Activate a session in Academic Setup')
                ->color($activeSession ? 'success' : 'warning'),
            Stat::make('Active Term', $activeTerm?->name ?? 'Not Set')
                ->description($activeTerm?->academicSession?->name ?? 'Activate a term in Academic Setup')
                ->color($activeTerm ? 'success' : 'warning'),
            Stat::make('Classes', (string) $classCount)
                ->description("{$sectionCount} school sections"),
            Stat::make('Active Class Arms', (string) $activeArmCount)
                ->description('Across all class levels'),
        ];
    }
}
