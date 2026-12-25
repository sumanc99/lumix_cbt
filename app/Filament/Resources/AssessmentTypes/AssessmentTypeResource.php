<?php

namespace App\Filament\Resources\AssessmentTypes;

use App\Enums\AssessmentCategory;
use App\Filament\Resources\AssessmentTypes\Pages\CreateAssessmentType;
use App\Filament\Resources\AssessmentTypes\Pages\EditAssessmentType;
use App\Filament\Resources\AssessmentTypes\Pages\ListAssessmentTypes;
use App\Models\AssessmentType;
use BackedEnum;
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
use Illuminate\Support\Str;
use UnitEnum;

class AssessmentTypeResource extends Resource
{
    protected static ?string $model = AssessmentType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'CBT & Assessments';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. CA 1, Topic Test, First Term Examination')
                    ->unique(ignoreRecord: true)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        if (blank($get('slug')) && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('category')
                    ->options(AssessmentCategory::options())
                    ->required(),
                TextInput::make('default_max_score')
                    ->label('Default Max Score')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0.5)
                    ->placeholder('e.g. 10, 20, or 60'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                        ? $state->label()
                        : (AssessmentCategory::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                        ? $state->color()
                        : (AssessmentCategory::tryFrom((string) $state)?->color() ?? 'gray'))
                    ->sortable(),
                TextColumn::make('default_max_score')
                    ->label('Default Max')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('cbts_count')
                    ->counts('cbts')
                    ->label('Assessments')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(AssessmentCategory::options()),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentTypes::route('/'),
            'create' => CreateAssessmentType::route('/create'),
            'edit' => EditAssessmentType::route('/{record}/edit'),
        ];
    }
}
