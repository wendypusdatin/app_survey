<?php

namespace App\Filament\Resources\AppModuleResource\Pages;

use App\Filament\Resources\AppModuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAppModules extends ListRecords
{
    protected static string $resource = AppModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
