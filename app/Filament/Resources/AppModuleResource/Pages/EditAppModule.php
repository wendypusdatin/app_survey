<?php

namespace App\Filament\Resources\AppModuleResource\Pages;

use App\Filament\Resources\AppModuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAppModule extends EditRecord
{
    protected static string $resource = AppModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
