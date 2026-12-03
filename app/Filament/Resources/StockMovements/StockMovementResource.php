<?php

namespace App\Filament\Resources\StockMovements;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\StockMovement;
use App\Support\Fmt;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockMovementResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'gerak stok';

    protected static ?string $pluralModelLabel = 'Kartu stok';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Gudang];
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['item.stockUnit', 'warehouse', 'lot', 'user']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('date')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('item.name')->label('Bahan')->searchable(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => StockMovement::TYPES[$state] ?? $state),
                TextColumn::make('lot.lot_number')->label('Lot')->toggleable(),
                TextColumn::make('qty')->label('Qty')
                    ->formatStateUsing(fn ($state, StockMovement $r) => ((float) $state > 0 ? '+' : '').Fmt::qty($state).' '.$r->item->stockUnit?->code)
                    ->color(fn ($state) => (float) $state < 0 ? 'danger' : 'success'),
                TextColumn::make('unit_cost')->label('Harga/satuan')->formatStateUsing(fn ($state) => Fmt::rp($state, 2)),
                TextColumn::make('value')->label('Nilai')
                    ->state(fn (StockMovement $r) => $r->value())->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('user.name')->label('Oleh')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notes')->label('Catatan')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('item_id')->label('Bahan')->relationship('item', 'name')->searchable()->preload(),
                SelectFilter::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name'),
                SelectFilter::make('type')->label('Jenis')->options(StockMovement::TYPES),
                Filter::make('period')->label('Periode')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
