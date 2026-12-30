<?php

namespace App\Filament\Resources\ReusableLabelResource\Pages;

use App\Filament\Resources\ReusableLabelResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReusableLabels extends ListRecords
{
    protected static string $resource = ReusableLabelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
