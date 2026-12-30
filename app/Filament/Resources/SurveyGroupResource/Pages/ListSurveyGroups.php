<?php

namespace App\Filament\Resources\SurveyGroupResource\Pages;

use App\Filament\Resources\SurveyGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSurveyGroups extends ListRecords
{
    protected static string $resource = SurveyGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
