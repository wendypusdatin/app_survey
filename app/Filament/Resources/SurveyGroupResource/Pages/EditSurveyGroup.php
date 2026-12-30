<?php

namespace App\Filament\Resources\SurveyGroupResource\Pages;

use App\Filament\Resources\SurveyGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSurveyGroup extends EditRecord
{
    protected static string $resource = SurveyGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
