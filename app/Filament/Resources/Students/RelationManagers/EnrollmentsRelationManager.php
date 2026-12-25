<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\EnrollmentStatus;
use App\Models\AcademicSession;
use App\Models\ClassArm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Academic Enrollments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_session_id')
                    ->label('Academic Session')
                    ->relationship('academicSession', 'name')
                    ->default(fn (): ?int => AcademicSession::current()?->id)
                    ->required()
                    ->preload()
                    ->searchable()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                            'student_id',
                            $this->getOwnerRecord()->getKey()
                        )
                    ),
                Select::make('school_class_id')
                    ->label('Class')
                    ->relationship('schoolClass', 'name')
                    ->required()
                    ->preload()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set): mixed => $set('class_arm_id', null)),
                Select::make('class_arm_id')
                    ->label('Class Arm')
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
                    ->required()
                    ->searchable(),
                Select::make('subject_category_id')
                    ->label('Subject Category (Optional)')
                    ->relationship('subjectCategory', 'name')
                    ->preload()
                    ->searchable()
                    ->nullable()
                    ->helperText('Leave blank for Junior Secondary (JSS) or assign Science/Arts/Commercial for Senior Secondary (SSS).'),
                Select::make('status')
                    ->options(EnrollmentStatus::options())
                    ->default(EnrollmentStatus::Active->value)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('academicSession.name')
                    ->label('Session')
                    ->sortable(),
                TextColumn::make('schoolClass.name')
                    ->label('Class')
                    ->sortable(),
                TextColumn::make('classArm.full_name')
                    ->label('Arm'),
                TextColumn::make('subjectCategory.name')
                    ->label('Category')
                    ->badge()
                    ->placeholder('General / None'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (EnrollmentStatus|string|null $state): string => $state instanceof EnrollmentStatus
                        ? $state->label()
                        : (EnrollmentStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (EnrollmentStatus|string|null $state): string => $state instanceof EnrollmentStatus
                        ? $state->color()
                        : (EnrollmentStatus::tryFrom((string) $state)?->color() ?? 'gray')),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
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
