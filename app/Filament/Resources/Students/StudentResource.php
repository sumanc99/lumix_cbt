<?php

namespace App\Filament\Resources\Students;

use App\Actions\Academic\PromoteStudentsAction;
use App\Enums\StudentStatus;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\Students\RelationManagers\ResultsRelationManager;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectCategory;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Students';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'fullname';

    public static function getNavigationBadge(): ?string
    {
        $count = Student::query()->where('status', StudentStatus::Active->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['fullname', 'admission_number'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('admission_number')
                    ->label('Admission Number')
                    ->required()
                    ->maxLength(50)
                    ->placeholder('e.g. STU-2026-0001')
                    ->unique(ignoreRecord: true),
                TextInput::make('fullname')
                    ->label('Full Name')
                    ->required()
                    ->maxLength(255),
                Select::make('status')
                    ->options(StudentStatus::options())
                    ->default(StudentStatus::Active->value)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'currentEnrollment.classArm.schoolClass',
                'currentEnrollment.subjectCategory',
            ]))
            ->recordTitleAttribute('fullname')
            ->defaultSort('fullname')
            ->columns([
                TextColumn::make('admission_number')
                    ->label('Admission No.')
                    ->badge()
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('fullname')
                    ->label('Full Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('currentEnrollment.classArm.full_name')
                    ->label('Current Class')
                    ->placeholder('Not Enrolled'),
                TextColumn::make('currentEnrollment.subjectCategory.name')
                    ->label('Category')
                    ->badge()
                    ->placeholder('General / None'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (StudentStatus|string|null $state): string => $state instanceof StudentStatus
                        ? $state->label()
                        : (StudentStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (StudentStatus|string|null $state): string => $state instanceof StudentStatus
                        ? $state->color()
                        : (StudentStatus::tryFrom((string) $state)?->color() ?? 'gray'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(StudentStatus::options()),
                SelectFilter::make('school_class_id')
                    ->label('Current Class')
                    ->options(fn (): array => SchoolClass::query()->orderBy('level_order')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('currentEnrollment', fn (Builder $enrollmentQuery): Builder => $enrollmentQuery->where('school_class_id', $data['value']));
                    }),
                SelectFilter::make('class_arm_id')
                    ->label('Current Arm')
                    ->options(fn (): array => ClassArm::query()
                        ->with('schoolClass')
                        ->get()
                        ->sortBy(fn (ClassArm $arm): string => sprintf('%03d-%s', $arm->schoolClass?->level_order ?? 0, $arm->name))
                        ->mapWithKeys(fn (ClassArm $arm): array => [$arm->id => $arm->full_name])
                        ->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('currentEnrollment', fn (Builder $enrollmentQuery): Builder => $enrollmentQuery->where('class_arm_id', $data['value']));
                    }),
                SelectFilter::make('subject_category_id')
                    ->label('Category')
                    ->options(fn (): array => SubjectCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('currentEnrollment', fn (Builder $enrollmentQuery): Builder => $enrollmentQuery->where('subject_category_id', $data['value']));
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('promote')
                        ->label('Promote to Next Session')
                        ->icon(Heroicon::OutlinedArrowTrendingUp)
                        ->schema([
                            Select::make('source_session_id')
                                ->label('Source Academic Session')
                                ->options(fn (): array => AcademicSession::query()->orderByDesc('name')->pluck('name', 'id')->all())
                                ->default(fn (): ?int => AcademicSession::current()?->id)
                                ->required(),
                            Select::make('target_session_id')
                                ->label('Target Academic Session')
                                ->options(fn (): array => AcademicSession::query()->orderByDesc('name')->pluck('name', 'id')->all())
                                ->different('source_session_id')
                                ->required(),
                            TextInput::make('preferred_arm_name')
                                ->label('Preferred Target Arm (Optional)')
                                ->placeholder('Leave blank to keep matching arm (e.g. A -> A)')
                                ->maxLength(50),
                        ])
                        ->action(function (Collection $records, array $data, PromoteStudentsAction $promoteStudents): void {
                            $sourceSession = AcademicSession::query()->findOrFail($data['source_session_id']);
                            $targetSession = AcademicSession::query()->findOrFail($data['target_session_id']);

                            $summary = $promoteStudents->execute(
                                students: $records,
                                sourceSession: $sourceSession,
                                targetSession: $targetSession,
                                preferredArmName: filled($data['preferred_arm_name'] ?? null) ? $data['preferred_arm_name'] : null,
                            );

                            Notification::make()
                                ->title('Student progression completed')
                                ->body("Promoted: {$summary['promoted']} | Graduated: {$summary['graduated']} | Skipped: {$summary['skipped']}")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            EnrollmentsRelationManager::class,
            ResultsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }
}
