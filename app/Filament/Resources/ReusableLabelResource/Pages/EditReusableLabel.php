<?php

namespace App\Filament\Resources\ReusableLabelResource\Pages;

use App\Filament\Resources\ReusableLabelResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReusableLabel extends EditRecord
{
    protected static string $resource = ReusableLabelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
