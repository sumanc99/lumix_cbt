<?php

namespace App\Filament\Resources\Results;

use App\Enums\AssessmentCategory;
use App\Filament\Resources\Results\Pages\ListResults;
use App\Filament\Resources\Results\Pages\ViewResult;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\ClassArm;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Services\ResultCsvExportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ResultResource extends Resource
{
    protected static ?string $model = Result::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Results & Reports';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = Result::query()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'student',
            'classArm.schoolClass',
            'cbt.academicSession',
            'cbt.term',
            'cbt.schoolClass',
            'cbt.subject',
            'cbt.assessmentType',
            'attempt.answers.question',
            'attempt.answers.option',
        ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Result Summary')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('student.fullname')
                            ->label('Student'),
                        TextEntry::make('student.admission_number')
                            ->label('Admission No.')
                            ->badge()
                            ->placeholder('—'),
                        TextEntry::make('classArm.full_name')
                            ->label('Class Arm')
                            ->placeholder(fn (Result $record): string => $record->cbt?->schoolClass?->name ?? '—'),
                        TextEntry::make('cbt.academicSession.name')
                            ->label('Session'),
                        TextEntry::make('cbt.term.name')
                            ->label('Term'),
                        TextEntry::make('cbt.subject.name')
                            ->label('Subject'),
                        TextEntry::make('cbt.assessmentType.category')
                            ->label('Category')
                            ->badge()
                            ->formatStateUsing(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                                ? $state->label()
                                : (AssessmentCategory::tryFrom((string) $state)?->label() ?? '—'))
                            ->color(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                                ? $state->color()
                                : (AssessmentCategory::tryFrom((string) $state)?->color() ?? 'gray')),
                        TextEntry::make('cbt.assessmentType.name')
                            ->label('Assessment Type'),
                        TextEntry::make('cbt.title')
                            ->label('Assessment Title'),
                        TextEntry::make('score_display')
                            ->label('Score')
                            ->state(fn (Result $record): string => "{$record->score} / {$record->total_marks} ({$record->percentage}%)"),
                        TextEntry::make('breakdown')
                            ->label('Breakdown')
                            ->state(fn (Result $record): string => "Correct: {$record->correct_answers} | Wrong: {$record->wrong_answers} | Unanswered: {$record->unanswered}"),
                        TextEntry::make('finalized_at')
                            ->label('Finalized At')
                            ->dateTime()
                            ->placeholder('—'),
                    ]),

                Section::make('Attempt Answer Breakdown')
                    ->schema([
                        RepeatableEntry::make('attempt.answers')
                            ->label('')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('question.question')
                                    ->label('Question')
                                    ->columnSpan(2),
                                TextEntry::make('option.option_text')
                                    ->label('Selected Answer')
                                    ->placeholder('Unanswered'),
                                IconEntry::make('is_right')
                                    ->label('Correct?')
                                    ->state(fn (Model $record): bool => (bool) $record->option?->is_correct)
                                    ->boolean(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'student',
                'classArm.schoolClass',
                'cbt.academicSession',
                'cbt.term',
                'cbt.schoolClass',
                'cbt.subject',
                'cbt.assessmentType',
            ]))
            ->defaultSort('finalized_at', 'desc')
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
                TextColumn::make('class_display')
                    ->label('Class / Arm')
                    ->state(fn (Result $record): string => $record->classArm?->full_name ?? $record->cbt?->schoolClass?->name ?? '—'),
                TextColumn::make('cbt.subject.name')
                    ->label('Subject')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cbt.assessmentType.category')
                    ->label('Category')
                    ->badge()
                    ->formatStateUsing(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                        ? $state->label()
                        : (AssessmentCategory::tryFrom((string) $state)?->label() ?? '—'))
                    ->color(fn (AssessmentCategory|string|null $state): string => $state instanceof AssessmentCategory
                        ? $state->color()
                        : (AssessmentCategory::tryFrom((string) $state)?->color() ?? 'gray')),
                TextColumn::make('cbt.assessmentType.name')
                    ->label('Type')
                    ->sortable(),
                TextColumn::make('cbt.title')
                    ->label('Assessment')
                    ->limit(35)
                    ->searchable(),
                TextColumn::make('score_display')
                    ->label('Score')
                    ->state(fn (Result $record): string => "{$record->score} / {$record->total_marks}")
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('score', $direction)),
                TextColumn::make('percentage')
                    ->label('%')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('finalized_at')
                    ->label('Finalized')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Category (Tests vs Exams)')
                    ->options(AssessmentCategory::options())
                    ->query(function (Builder $query, array $data): Builder {
                        $category = AssessmentCategory::tryFrom((string) ($data['value'] ?? ''));

                        return $category ? $query->forCategory($category) : $query;
                    }),
                SelectFilter::make('assessment_type_id')
                    ->label('Assessment Type')
                    ->options(fn (): array => AssessmentType::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->forAssessmentType((int) $data['value'])
                        : $query),
                SelectFilter::make('academic_session_id')
                    ->label('Session')
                    ->options(fn (): array => AcademicSession::query()->orderByDesc('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->forSession((int) $data['value'])
                        : $query),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->options(fn (): array => Term::query()->with('academicSession')->get()->mapWithKeys(fn (Term $term): array => [
                        $term->id => "{$term->name} ({$term->academicSession?->name})",
                    ])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->forTerm((int) $data['value'])
                        : $query),
                SelectFilter::make('school_class_id')
                    ->label('Class')
                    ->options(fn (): array => SchoolClass::query()->orderBy('level_order')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->forClass((int) $data['value'])
                        : $query),
                SelectFilter::make('class_arm_id')
                    ->label('Class Arm')
                    ->options(fn (): array => ClassArm::query()
                        ->with('schoolClass')
                        ->get()
                        ->sortBy(fn (ClassArm $arm): string => sprintf('%03d-%s', $arm->schoolClass?->level_order ?? 0, $arm->name))
                        ->mapWithKeys(fn (ClassArm $arm): array => [$arm->id => $arm->full_name])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->forClassArm((int) $data['value'])
                        : $query),
                SelectFilter::make('subject_id')
                    ->label('Subject')
                    ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->forSubject((int) $data['value'])
                        : $query),
            ])
            ->headerActions([
                Action::make('export_csv')
                    ->label('Export Filtered CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (HasTable $livewire, ResultCsvExportService $exporter): StreamedResponse {
                        return $exporter->streamDownload(
                            $livewire->getFilteredTableQuery(),
                            'cbt-results-'.now()->format('Y-m-d-His').'.csv'
                        );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('export_selected_csv')
                        ->label('Export Selected CSV')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->action(fn (Collection $records, ResultCsvExportService $exporter): StreamedResponse => $exporter->streamDownload(
                            $records,
                            'cbt-results-selected-'.now()->format('Y-m-d-His').'.csv'
                        )),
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
            'index' => ListResults::route('/'),
            'view' => ViewResult::route('/{record}'),
        ];
    }
}
