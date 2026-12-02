<?php

namespace App\Filament\Resources\WasteReasons\Pages;

use App\Filament\Resources\WasteReasons\WasteReasonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWasteReasons extends ManageRecords
{
    protected static string $resource = WasteReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
