<?php

namespace App\Filament\Resources\AssessmentStandardResource\Pages;

use App\Filament\Resources\AssessmentStandardResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentStandards extends ListRecords
{
    protected static string $resource = AssessmentStandardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
