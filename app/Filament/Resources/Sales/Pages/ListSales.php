<?php

namespace App\Filament\Resources\Sales\Pages;

use App\Filament\Pages\Kasir;
use App\Filament\Resources\Sales\SaleResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListSales extends ListRecords
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kasir')->label('Buka kasir')->icon(Heroicon::OutlinedCalculator)->url(Kasir::getUrl()),
        ];
    }
}
