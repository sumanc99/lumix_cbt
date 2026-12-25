<?php

namespace App\Filament\Resources\Cbts\Pages;

use App\Filament\Resources\Cbts\CbtResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCbt extends EditRecord
{
    protected static string $resource = CbtResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
