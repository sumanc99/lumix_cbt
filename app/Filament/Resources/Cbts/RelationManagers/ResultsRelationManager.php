<?php

namespace App\Filament\Resources\Cbts\RelationManagers;

use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\Result;
use App\Services\ResultCsvExportService;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'results';

    protected static ?string $title = 'Results & Scoreboard';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'student',
                'classArm.schoolClass',
            ]))
            ->defaultSort('score', 'desc')
            ->columns([
                TextColumn::make('student.admission_number')
                    ->label('Admission No.')
                    ->badge()
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('student.fullname')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('classArm.full_name')
                    ->label('Class Arm')
                    ->placeholder('—'),
                TextColumn::make('score_display')
                    ->label('Score')
                    ->state(fn (Result $record): string => "{$record->score} / {$record->total_marks}")
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('score', $direction)),
                TextColumn::make('percentage')
                    ->label('%')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('correct_answers')
                    ->label('Correct'),
                TextColumn::make('wrong_answers')
                    ->label('Wrong'),
                TextColumn::make('unanswered')
                    ->label('Skipped'),
                TextColumn::make('finalized_at')
                    ->label('Finalized')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('class_arm_id')
                    ->label('Class Arm')
                    ->options(fn (): array => ClassArm::query()
                        ->where('school_class_id', $cbt->school_class_id)
                        ->with('schoolClass')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (ClassArm $arm): array => [$arm->id => $arm->full_name])
                        ->all()),
            ])
            ->headerActions([
                Action::make('export_csv')
                    ->label('Export Scoreboard CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (HasTable $livewire, ResultCsvExportService $exporter) use ($cbt): StreamedResponse {
                        return $exporter->streamDownload(
                            $livewire->getFilteredTableQuery(),
                            'assessment-'.$cbt->id.'-results-'.now()->format('Y-m-d-His').'.csv'
                        );
                    }),
            ]);
    }
}
