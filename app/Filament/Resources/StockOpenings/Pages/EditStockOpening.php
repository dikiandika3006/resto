<?php

namespace App\Filament\Resources\StockOpenings\Pages;

use App\Filament\Resources\StockOpenings\StockOpeningResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStockOpening extends EditRecord
{
    protected static string $resource = StockOpeningResource::class;

    protected function getHeaderActions(): array
    {
        return [
            StockOpeningResource::postAction()->after(fn () => $this->refreshFormData(['status'])),
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return $this->getRecord()->isPosted() ? [] : parent::getFormActions();
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Simpan draft');
    }
}
