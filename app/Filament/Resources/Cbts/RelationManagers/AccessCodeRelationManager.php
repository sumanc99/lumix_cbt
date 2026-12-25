<?php

namespace App\Filament\Resources\Cbts\RelationManagers;

use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Enums\AccessCodeStatus;
use App\Models\AccessCode;
use App\Models\Cbt;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class AccessCodeRelationManager extends RelationManager
{
    protected static string $relationship = 'accessCode';

    protected static ?string $title = 'Access Codes';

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
                'student.currentEnrollment.classArm.schoolClass',
            ]))
            ->recordTitleAttribute('code')
            ->defaultSort('created_at', 'desc')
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
                TextColumn::make('code')
                    ->label('Access Code')
                    ->badge()
                    ->copyable()
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AccessCodeStatus|string|null $state): string => $state instanceof AccessCodeStatus
                        ? $state->label()
                        : (AccessCodeStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (AccessCodeStatus|string|null $state): string => $state instanceof AccessCodeStatus
                        ? $state->color()
                        : (AccessCodeStatus::tryFrom((string) $state)?->color() ?? 'gray'))
                    ->sortable(),
                TextColumn::make('used_at')
                    ->label('Used At')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AccessCodeStatus::options()),
            ])
            ->headerActions([
                Action::make('generate')
                    ->label('Generate Access Codes')
                    ->icon(Heroicon::OutlinedKey)
                    ->action(function (GenerateAccessCodesAction $generateAccessCodes) use ($cbt): void {
                        $summary = $generateAccessCodes->execute($cbt);

                        Notification::make()
                            ->title('Access codes generated')
                            ->body("Created: {$summary['created']} | Already issued: {$summary['skipped']}")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('regenerate')
                    ->label('Regenerate')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (AccessCode $record): bool => $record->status !== AccessCodeStatus::Used)
                    ->action(function (AccessCode $record, GenerateAccessCodesAction $generateAccessCodes): void {
                        try {
                            $updated = $generateAccessCodes->regenerate($record);

                            Notification::make()
                                ->title("New code issued: {$updated->code}")
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Unable to regenerate code')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (AccessCode $record): bool => $record->status === AccessCodeStatus::Active)
                    ->action(function (AccessCode $record): void {
                        $record->update(['status' => AccessCodeStatus::Revoked]);

                        Notification::make()
                            ->title("Access code {$record->code} revoked.")
                            ->warning()
                            ->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (AccessCode $record): bool => $record->status !== AccessCodeStatus::Used),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
