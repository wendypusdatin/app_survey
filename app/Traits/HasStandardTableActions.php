<?php

namespace App\Traits;

use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Actions\ViewAction;

trait HasStandardTableActions
{
    public static function getStandardRowActions(bool $withSoftDeletes = true): array
    {
        $actions = [
            ViewAction::make()->label('Lihat')->color('info'),
            EditAction::make()->label('Ubah')->color('warning'),
            DeleteAction::make()->label('Hapus'),
        ];

        if ($withSoftDeletes) {
            $actions[] = RestoreAction::make()->label('Pulihkan');
            $actions[] = ForceDeleteAction::make()->label('Hapus Permanen');
        }

        return $actions;
    }

    public static function getStandardBulkActions(bool $withSoftDeletes = true): array
    {
        $bulk = [
            DeleteBulkAction::make()->label('Hapus Terpilih'),
        ];

        if ($withSoftDeletes) {
            $bulk[] = RestoreBulkAction::make()->label('Pulihkan Terpilih');
            $bulk[] = ForceDeleteBulkAction::make()->label('Hapus Permanen Terpilih');
        }

        return [
            BulkActionGroup::make($bulk),
        ];
    }
}
