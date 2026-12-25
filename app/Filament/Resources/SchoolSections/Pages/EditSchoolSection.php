<?php

namespace App\Filament\Resources\SchoolSections\Pages;

use App\Filament\Resources\SchoolSections\SchoolSectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSchoolSection extends EditRecord
{
    protected static string $resource = SchoolSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
