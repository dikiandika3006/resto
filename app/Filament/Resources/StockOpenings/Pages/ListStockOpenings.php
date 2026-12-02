<?php

namespace App\Filament\Resources\StockOpenings\Pages;

use App\Filament\Resources\StockOpenings\StockOpeningResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStockOpenings extends ListRecords
{
    protected static string $resource = StockOpeningResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
