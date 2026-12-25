<?php

namespace App\Filament\Resources\Cbts\RelationManagers;

use App\Actions\Assessment\SubmitAttemptAction;
use App\Enums\AttemptStatus;
use App\Models\Attempt;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';

    protected static ?string $title = 'Live Monitoring (Attempts)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['student.currentEnrollment.classArm.schoolClass', 'cbt'])
                ->withCount(['answers' => fn (Builder $answerQuery): Builder => $answerQuery->whereNotNull('option_id')]))
            ->defaultSort('started_at', 'desc')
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
                TextColumn::make('student.currentEnrollment.classArm.full_name')
                    ->label('Class / Arm')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AttemptStatus|string|null $state): string => $state instanceof AttemptStatus
                        ? $state->label()
                        : (AttemptStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (AttemptStatus|string|null $state): string => $state instanceof AttemptStatus
                        ? $state->color()
                        : (AttemptStatus::tryFrom((string) $state)?->color() ?? 'gray'))
                    ->sortable(),
                TextColumn::make('progress')
                    ->label('Answered')
                    ->state(fn (Attempt $record): string => "{$record->answers_count} / {$record->cbt->total_questions}"),
                TextColumn::make('started_at')
                    ->label('Started')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Deadline')
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AttemptStatus::options()),
            ])
            ->recordActions([
                Action::make('force_submit')
                    ->label('Force Submit & Score')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Attempt $record): bool => $record->status === AttemptStatus::InProgress)
                    ->action(function (Attempt $record, SubmitAttemptAction $submitAttempt): void {
                        $result = $submitAttempt->execute($record, autoSubmitted: true);

                        Notification::make()
                            ->title('Attempt submitted and scored')
                            ->body("Score: {$result->score} / {$result->total_marks} ({$result->percentage}%)")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
