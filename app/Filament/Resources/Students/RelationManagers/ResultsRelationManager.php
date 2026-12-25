<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\AssessmentCategory;
use App\Models\Result;
use App\Services\ResultCsvExportService;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'results';

    protected static ?string $title = 'Assessment Results';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'classArm.schoolClass',
                'cbt.academicSession',
                'cbt.term',
                'cbt.subject',
                'cbt.assessmentType',
            ]))
            ->defaultSort('finalized_at', 'desc')
            ->columns([
                TextColumn::make('cbt.academicSession.name')
                    ->label('Session'),
                TextColumn::make('cbt.term.name')
                    ->label('Term'),
                TextColumn::make('cbt.subject.name')
                    ->label('Subject')
                    ->searchable(),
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
                    ->label('Type'),
                TextColumn::make('cbt.title')
                    ->label('Assessment')
                    ->limit(35),
                TextColumn::make('score_display')
                    ->label('Score')
                    ->state(fn (Result $record): string => "{$record->score} / {$record->total_marks}"),
                TextColumn::make('percentage')
                    ->label('%')
                    ->suffix('%')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Category')
                    ->options(AssessmentCategory::options())
                    ->query(function (Builder $query, array $data): Builder {
                        $category = AssessmentCategory::tryFrom((string) ($data['value'] ?? ''));

                        return $category ? $query->forCategory($category) : $query;
                    }),
            ])
            ->headerActions([
                Action::make('export_csv')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (HasTable $livewire, ResultCsvExportService $exporter): StreamedResponse {
                        return $exporter->streamDownload(
                            $livewire->getFilteredTableQuery(),
                            'student-results-'.now()->format('Y-m-d-His').'.csv'
                        );
                    }),
            ]);
    }
}
