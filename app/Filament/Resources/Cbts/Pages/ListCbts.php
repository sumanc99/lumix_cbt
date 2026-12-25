<?php

namespace App\Filament\Resources\Cbts\Pages;

use App\Filament\Resources\Cbts\CbtResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCbts extends ListRecords
{
    protected static string $resource = CbtResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
