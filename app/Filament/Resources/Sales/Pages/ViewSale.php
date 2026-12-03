<?php

namespace App\Filament\Resources\Sales\Pages;

use App\Filament\Resources\Sales\SaleResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewSale extends ViewRecord
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('receipt')->label('Cetak struk')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn () => route('sales.receipt', $this->getRecord()), shouldOpenInNewTab: true),
            SaleResource::voidAction()->after(fn () => $this->refreshFormData(['status', 'void_reason'])),
        ];
    }
}
