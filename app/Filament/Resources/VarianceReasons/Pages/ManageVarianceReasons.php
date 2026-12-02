<?php

namespace App\Filament\Resources\VarianceReasons\Pages;

use App\Filament\Resources\VarianceReasons\VarianceReasonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVarianceReasons extends ManageRecords
{
    protected static string $resource = VarianceReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
