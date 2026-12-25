<?php

namespace App\Filament\Resources\SchoolClasses;

use App\Filament\Resources\SchoolClasses\Pages\CreateSchoolClass;
use App\Filament\Resources\SchoolClasses\Pages\EditSchoolClass;
use App\Filament\Resources\SchoolClasses\Pages\ListSchoolClasses;
use App\Filament\Resources\SchoolClasses\RelationManagers\ClassArmsRelationManager;
use App\Filament\Resources\SchoolClasses\RelationManagers\SubjectsRelationManager;
use App\Models\SchoolClass;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SchoolClassResource extends Resource
{
    protected static ?string $model = SchoolClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Academic Setup';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Class';

    protected static ?string $pluralModelLabel = 'Classes';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('school_section_id')
                    ->label('Section')
                    ->relationship('schoolSection', 'name')
                    ->required()
                    ->preload()
                    ->searchable(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. JSS 1')
                    ->unique(ignoreRecord: true),
                TextInput::make('level_order')
                    ->label('Level Order')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->default(1),
                Toggle::make('is_terminal')
                    ->label('Terminal / Graduating Class')
                    ->helperText('Enable for the final class level (e.g. SSS 3) that graduates instead of promoting.')
                    ->live()
                    ->afterStateUpdated(function (bool $state, Set $set): void {
                        if ($state) {
                            $set('next_class_id', null);
                        }
                    }),
                Select::make('next_class_id')
                    ->label('Next Class (Progression)')
                    ->relationship(
                        name: 'nextClass',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query, ?SchoolClass $record): Builder => $record
                            ? $query->whereKeyNot($record->getKey())->orderBy('level_order')
                            : $query->orderBy('level_order')
                    )
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->disabled(fn (Get $get): bool => (bool) $get('is_terminal'))
                    ->dehydrated()
                    ->helperText('Configure which class level students progress into next academic session.')
                    ->rule(fn (?SchoolClass $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if ($value === null || $record === null) {
                            return;
                        }

                        if ((int) $value === (int) $record->getKey()) {
                            $fail('A class cannot progress to itself.');

                            return;
                        }

                        if ($record->wouldCreateProgressionCycle((int) $value)) {
                            $fail('This selection creates a circular class progression path.');
                        }
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('level_order')
            ->columns([
                TextColumn::make('level_order')
                    ->label('Order')
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('schoolSection.code')
                    ->label('Section')
                    ->badge()
                    ->sortable(),
                TextColumn::make('class_arms_count')
                    ->counts('classArms')
                    ->label('Arms')
                    ->sortable(),
                TextColumn::make('nextClass.name')
                    ->label('Progresses To')
                    ->placeholder('Terminal / None'),
                IconColumn::make('is_terminal')
                    ->label('Terminal')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('school_section_id')
                    ->label('Section')
                    ->relationship('schoolSection', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ClassArmsRelationManager::class,
            SubjectsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchoolClasses::route('/'),
            'create' => CreateSchoolClass::route('/create'),
            'edit' => EditSchoolClass::route('/{record}/edit'),
        ];
    }
}
