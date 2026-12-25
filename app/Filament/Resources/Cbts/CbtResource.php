<?php

namespace App\Filament\Resources\Cbts;

use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Actions\Assessment\PublishAssessmentAction;
use App\Enums\AssessmentCategory;
use App\Enums\AssessmentStatus;
use App\Filament\Resources\Cbts\Pages\CreateCbt;
use App\Filament\Resources\Cbts\Pages\EditCbt;
use App\Filament\Resources\Cbts\Pages\ListCbts;
use App\Filament\Resources\Cbts\RelationManagers\AccessCodeRelationManager;
use App\Filament\Resources\Cbts\RelationManagers\AttemptsRelationManager;
use App\Filament\Resources\Cbts\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\Cbts\RelationManagers\ResultsRelationManager;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class CbtResource extends Resource
{
    protected static ?string $model = Cbt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'CBT & Assessments';

    protected static ?string $navigationLabel = 'CBT Assessments';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Assessment';

    protected static ?string $pluralModelLabel = 'Assessments';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $activeCount = Cbt::query()->where('status', AssessmentStatus::Active->value)->count();

        return $activeCount > 0 ? (string) $activeCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assessment Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. First Term CA 1 - Mathematics'),
                        Select::make('assessment_type_id')
                            ->label('Assessment Type')
                            ->options(fn (): array => AssessmentType::query()
                                ->active()
                                ->orderBy('category')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (AssessmentType $type): array => [
                                    $type->id => "{$type->name} ({$type->category->label()})",
                                ])
                                ->all())
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if (blank($state) || filled($get('total_marks'))) {
                                    return;
                                }

                                $defaultMax = AssessmentType::query()->whereKey($state)->value('default_max_score');

                                if ($defaultMax !== null) {
                                    $set('total_marks', $defaultMax);
                                }
                            }),
                        Textarea::make('instructions')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Enter instructions students will read before starting the assessment.'),
                    ]),

                Section::make('Academic Context')
                    ->columns(2)
                    ->schema([
                        Select::make('academic_session_id')
                            ->label('Academic Session')
                            ->options(fn (): array => AcademicSession::query()->orderByDesc('name')->pluck('name', 'id')->all())
                            ->default(fn (): ?int => AcademicSession::current()?->id)
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('term_id', null)),
                        Select::make('term_id')
                            ->label('Term')
                            ->options(function (Get $get): array {
                                $sessionId = $get('academic_session_id');

                                if (blank($sessionId)) {
                                    return [];
                                }

                                return Term::query()
                                    ->where('academic_session_id', $sessionId)
                                    ->orderBy('order')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->default(function (): ?int {
                                $activeSession = AcademicSession::current();
                                $activeTerm = Term::current();

                                if ($activeSession !== null && $activeTerm !== null && $activeTerm->academic_session_id === $activeSession->id) {
                                    return $activeTerm->id;
                                }

                                return null;
                            })
                            ->required()
                            ->searchable(),
                        Select::make('school_class_id')
                            ->label('Class')
                            ->options(fn (): array => SchoolClass::query()->orderBy('level_order')->pluck('name', 'id')->all())
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('class_arm_id', null);
                                $set('subject_id', null);
                            }),
                        Select::make('class_arm_id')
                            ->label('Class Arm (Optional)')
                            ->placeholder('All Arms')
                            ->helperText('Leave blank to target all arms of the selected class.')
                            ->options(function (Get $get): array {
                                $classId = $get('school_class_id');

                                if (blank($classId)) {
                                    return [];
                                }

                                return ClassArm::query()
                                    ->where('school_class_id', $classId)
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->nullable()
                            ->searchable(),
                        Select::make('subject_id')
                            ->label('Subject')
                            ->options(function (Get $get): array {
                                $classId = $get('school_class_id');

                                if (blank($classId)) {
                                    return [];
                                }

                                return Subject::query()
                                    ->active()
                                    ->whereHas('schoolClasses', fn (Builder $query): Builder => $query->whereKey($classId))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->required()
                            ->searchable()
                            ->columnSpanFull(),
                    ]),

                Section::make('Timing, Scoring & Lifecycle')
                    ->columns(2)
                    ->schema([
                        TextInput::make('duration')
                            ->label('Duration (Minutes)')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->minValue(1)
                            ->default(30),
                        TextInput::make('total_questions')
                            ->label('Number of Questions')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->minValue(1)
                            ->default(20),
                        TextInput::make('total_marks')
                            ->label('Total Marks')
                            ->numeric()
                            ->step('0.01')
                            ->required()
                            ->minValue(0.5),
                        TextInput::make('max_attempts')
                            ->label('Max Attempts')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->minValue(1)
                            ->default(1),
                        DateTimePicker::make('starts_at')
                            ->label('Available From')
                            ->nullable(),
                        DateTimePicker::make('ends_at')
                            ->label('Available Until')
                            ->after('starts_at')
                            ->nullable(),
                        Select::make('status')
                            ->options(function (?Cbt $record): array {
                                if ($record === null || ! ($record->status instanceof AssessmentStatus)) {
                                    return [AssessmentStatus::Draft->value => AssessmentStatus::Draft->label()];
                                }

                                $allowed = [$record->status, ...$record->status->allowedTransitions()];
                                $options = [];

                                foreach ($allowed as $status) {
                                    $options[$status->value] = $status->label();
                                }

                                return $options;
                            })
                            ->default(AssessmentStatus::Draft->value)
                            ->required(),
                        Toggle::make('shuffle_questions')
                            ->label('Shuffle Questions')
                            ->default(false),
                        Toggle::make('shuffle_options')
                            ->label('Shuffle Answer Options')
                            ->default(false),
                        Toggle::make('show_result_immediately')
                            ->label('Show Result Immediately After Submission')
                            ->default(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'assessmentType',
                'academicSession',
                'term',
                'subject',
                'schoolClass',
                'classArm.schoolClass',
            ])->withCount('questions'))
            ->recordTitleAttribute('title')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assessmentType.category')
                    ->label('Category')
                    ->badge()
                    ->formatStateUsing(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                        ? $state->label()
                        : (AssessmentCategory::tryFrom((string) $state)?->label() ?? '—'))
                    ->color(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                        ? $state->color()
                        : (AssessmentCategory::tryFrom((string) $state)?->color() ?? 'gray')),
                TextColumn::make('assessmentType.name')
                    ->label('Type')
                    ->sortable(),
                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('target_class')
                    ->label('Class / Arm')
                    ->state(fn (Cbt $record): string => $record->classArm?->full_name ?? $record->schoolClass?->name ?? '—'),
                TextColumn::make('duration')
                    ->label('Duration')
                    ->suffix(' min')
                    ->sortable(),
                TextColumn::make('questions_progress')
                    ->label('Questions')
                    ->state(fn (Cbt $record): string => "{$record->questions_count} / {$record->total_questions}"),
                TextColumn::make('total_marks')
                    ->label('Marks')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AssessmentStatus|string|null $state): string => $state instanceof AssessmentStatus
                        ? $state->label()
                        : (AssessmentStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (AssessmentStatus|string|null $state): string => $state instanceof AssessmentStatus
                        ? $state->color()
                        : (AssessmentStatus::tryFrom((string) $state)?->color() ?? 'gray'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Category')
                    ->options(AssessmentCategory::options())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('assessmentType', fn (Builder $typeQuery): Builder => $typeQuery->where('category', $data['value']));
                    }),
                SelectFilter::make('assessment_type_id')
                    ->label('Assessment Type')
                    ->relationship('assessmentType', 'name')
                    ->preload(),
                SelectFilter::make('academic_session_id')
                    ->label('Session')
                    ->relationship('academicSession', 'name')
                    ->preload(),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->relationship('term', 'name')
                    ->preload(),
                SelectFilter::make('school_class_id')
                    ->label('Class')
                    ->relationship('schoolClass', 'name')
                    ->preload(),
                SelectFilter::make('subject_id')
                    ->label('Subject')
                    ->relationship('subject', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->options(AssessmentStatus::options()),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('info')
                    ->visible(fn (Cbt $record): bool => $record->status === AssessmentStatus::Draft)
                    ->action(function (Cbt $record, PublishAssessmentAction $publishAssessment): void {
                        try {
                            $publishAssessment->publish($record);

                            Notification::make()
                                ->title("{$record->title} published.")
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Cannot publish assessment')
                                ->body(implode(' ', $exception->validator->errors()->all()))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('activate')
                    ->label('Activate')
                    ->icon(Heroicon::OutlinedPlay)
                    ->color('success')
                    ->visible(fn (Cbt $record): bool => in_array($record->status, [AssessmentStatus::Draft, AssessmentStatus::Published], true))
                    ->action(function (Cbt $record, PublishAssessmentAction $publishAssessment): void {
                        try {
                            $publishAssessment->activate($record);

                            Notification::make()
                                ->title("{$record->title} is now active.")
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Cannot activate assessment')
                                ->body(implode(' ', $exception->validator->errors()->all()))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('generate_codes')
                    ->label('Generate Codes')
                    ->icon(Heroicon::OutlinedKey)
                    ->visible(fn (Cbt $record): bool => in_array($record->status, [AssessmentStatus::Published, AssessmentStatus::Active], true))
                    ->action(function (Cbt $record, GenerateAccessCodesAction $generateAccessCodes): void {
                        $summary = $generateAccessCodes->execute($record);

                        Notification::make()
                            ->title('Access codes generated')
                            ->body("Created: {$summary['created']} | Already issued: {$summary['skipped']}")
                            ->success()
                            ->send();
                    }),
                Action::make('complete')
                    ->label('Complete')
                    ->icon(Heroicon::OutlinedFlag)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Cbt $record): bool => $record->status === AssessmentStatus::Active)
                    ->action(function (Cbt $record, PublishAssessmentAction $publishAssessment): void {
                        $publishAssessment->complete($record);

                        Notification::make()
                            ->title("{$record->title} marked completed.")
                            ->success()
                            ->send();
                    }),
                Action::make('close')
                    ->label('Close')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Cbt $record): bool => $record->status !== AssessmentStatus::Closed)
                    ->action(function (Cbt $record, PublishAssessmentAction $publishAssessment): void {
                        $publishAssessment->close($record);

                        Notification::make()
                            ->title("{$record->title} closed.")
                            ->warning()
                            ->send();
                    }),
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
            QuestionsRelationManager::class,
            AccessCodeRelationManager::class,
            AttemptsRelationManager::class,
            ResultsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCbts::route('/'),
            'create' => CreateCbt::route('/create'),
            'edit' => EditCbt::route('/{record}/edit'),
        ];
    }
}
