<?php

namespace App\Filament\Resources\Cbts\RelationManagers;

use App\Models\Cbt;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Questions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('question')
                    ->label('Question')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('image_path')
                    ->label('Question Image (Optional)')
                    ->image()
                    ->disk('public')
                    ->directory('questions')
                    ->maxSize(2048)
                    ->columnSpanFull(),
                TextInput::make('mark')
                    ->label('Mark')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0.25)
                    ->default(1)
                    ->required(),
                TextInput::make('position')
                    ->label('Order')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(fn (): int => (int) $this->getOwnerRecord()->questions()->max('position') + 1),
                Textarea::make('explanation')
                    ->label('Explanation / Marking Note (Optional)')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('options')
                    ->label('Answer Options')
                    ->relationship('options')
                    ->orderColumn('position')
                    ->minItems(2)
                    ->defaultItems(4)
                    ->addActionLabel('Add Option')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('option_text')
                            ->label('Option Text')
                            ->required()
                            ->maxLength(1000),
                        Toggle::make('is_correct')
                            ->label('Correct Answer')
                            ->default(false),
                    ])
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_array($value) || count($value) < 2) {
                            $fail('A question must have at least 2 answer options.');

                            return;
                        }

                        $correctCount = collect($value)
                            ->filter(fn (mixed $item): bool => is_array($item) && (bool) ($item['is_correct'] ?? false))
                            ->count();

                        if ($correctCount !== 1) {
                            $fail('Exactly one answer option must be marked as the correct answer.');
                        }
                    }),
            ]);
    }

    public function table(Table $table): Table
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();
        $addedCount = $cbt->questions()->count();
        $marksSum = (float) $cbt->questions()->sum('mark');
        $targetMarks = (float) $cbt->total_marks;
        $lockNotice = $cbt->canModifyQuestions()
            ? ''
            : ' — Locked (assessment is live, finished, or already attempted)';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['cbt', 'correctOption'])->withCount('options'))
            ->recordTitleAttribute('question')
            ->defaultSort('position')
            ->reorderable('position', fn (): bool => $cbt->canModifyQuestions())
            ->description(sprintf(
                'Questions: %d / %d | Allocated Marks: %s / %s%s',
                $addedCount,
                $cbt->total_questions,
                rtrim(rtrim(number_format($marksSum, 2, '.', ''), '0'), '.'),
                rtrim(rtrim(number_format($targetMarks, 2, '.', ''), '0'), '.'),
                $lockNotice
            ))
            ->columns([
                TextColumn::make('position')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('question')
                    ->limit(70)
                    ->searchable(),
                IconColumn::make('has_image')
                    ->label('Image')
                    ->state(fn (Model $record): bool => filled($record->getAttribute('image_path')))
                    ->boolean(),
                TextColumn::make('options_count')
                    ->label('Options'),
                TextColumn::make('correctOption.option_text')
                    ->label('Correct Answer')
                    ->limit(40)
                    ->placeholder('Missing!'),
                TextColumn::make('mark')
                    ->label('Mark')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => $cbt->canModifyQuestions()),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (): bool => $cbt->canModifyQuestions()),
                DeleteAction::make()
                    ->visible(fn (): bool => $cbt->canModifyQuestions()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => $cbt->canModifyQuestions()),
                ]),
            ]);
    }

    protected function canCreate(): bool
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();

        return $cbt->canModifyQuestions();
    }

    protected function canEdit(Model $record): bool
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();

        return $cbt->canModifyQuestions();
    }

    protected function canDelete(Model $record): bool
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();

        return $cbt->canModifyQuestions();
    }

    protected function canDeleteAny(): bool
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();

        return $cbt->canModifyQuestions();
    }

    protected function canReorder(): bool
    {
        /** @var Cbt $cbt */
        $cbt = $this->getOwnerRecord();

        return $cbt->canModifyQuestions();
    }
}
