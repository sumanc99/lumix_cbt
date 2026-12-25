<?php

namespace App\Filament\Resources\AcademicSessions\RelationManagers;

use App\Models\Term;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class TermsRelationManager extends RelationManager
{
    protected static string $relationship = 'terms';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. First Term')
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                            'academic_session_id',
                            $this->getOwnerRecord()->getKey()
                        )
                    ),
                TextInput::make('order')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->default(1),
                DatePicker::make('starts_at')
                    ->label('Start Date'),
                DatePicker::make('ends_at')
                    ->label('End Date')
                    ->afterOrEqual('starts_at'),
                Toggle::make('is_active')
                    ->label('Active Term')
                    ->helperText('Activating this term automatically activates its academic session and deactivates other terms.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('order')
            ->columns([
                TextColumn::make('order')
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Start Date')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('ends_at')
                    ->label('End Date')
                    ->date()
                    ->placeholder('—'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Set Active')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Term $record): bool => ! $record->is_active)
                    ->action(function (Term $record): void {
                        $record->activate();

                        Notification::make()
                            ->title("{$record->name} is now the active term.")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
