<?php

namespace App\Filament\Resources\StockLots;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\StockLots\Pages\ListStockLots;
use App\Models\StockLot;
use App\Support\Fmt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockLotResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = StockLot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Square3Stack3d;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'lot stok';

    protected static ?string $pluralModelLabel = 'Stok per lot';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Gudang, Role::Dapur];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['item.stockUnit', 'warehouse']))
            ->defaultSort('lot_date')
            ->columns([
                TextColumn::make('lot_number')->label('Lot')->searchable(),
                TextColumn::make('item.name')->label('Bahan')->searchable()->sortable(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('lot_date')->label('Tgl masuk')->date('d M Y')->sortable(),
                TextColumn::make('expiry_date')->label('Kedaluwarsa')->date('d M Y')->sortable()
                    ->color(fn (StockLot $r) => $r->expiry_date && $r->expiry_date->lte(now()->addDays(3)) ? 'danger' : null),
                TextColumn::make('initial_qty')->label('Qty awal')
                    ->formatStateUsing(fn ($state, StockLot $r) => Fmt::qty($state).' '.$r->item->stockUnit?->code),
                TextColumn::make('qty')->label('Sisa')
                    ->formatStateUsing(fn ($state, StockLot $r) => Fmt::qty($state).' '.$r->item->stockUnit?->code),
                TextColumn::make('unit_cost')->label('Harga/satuan')->formatStateUsing(fn ($state) => Fmt::rp($state, 2)),
                TextColumn::make('value')->label('Nilai sisa')
                    ->state(fn (StockLot $r) => (float) $r->qty * (float) $r->unit_cost)
                    ->formatStateUsing(fn ($state) => Fmt::rp($state)),
            ])
            ->filters([
                Filter::make('available')->label('Masih ada sisa')->default()
                    ->query(fn (Builder $query) => $query->where('qty', '>', 0)),
                Filter::make('expiring')->label('Kedaluwarsa ≤ 3 hari')
                    ->query(fn (Builder $query) => $query->where('qty', '>', 0)->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '<=', now()->addDays(3))),
                SelectFilter::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name'),
                SelectFilter::make('item_id')->label('Bahan')->relationship('item', 'name')->searchable()->preload(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockLots::route('/')];
    }
}
