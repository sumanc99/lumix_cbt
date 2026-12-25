<?php

namespace App\Filament\Resources\SchoolSections\Pages;

use App\Filament\Resources\SchoolSections\SchoolSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSchoolSections extends ListRecords
{
    protected static string $resource = SchoolSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
