<?php

namespace App\Filament\Resources\Items\Tables;

use App\Models\Item;
use App\Support\Fmt;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['stockUnit', 'category'])->withSum('lots as stock_qty', 'qty'))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => Item::TYPES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'wip' => 'warning', 'kemasan' => 'gray', default => 'primary'
                    }),
                TextColumn::make('category.name')->label('Kategori')->toggleable(),
                TextColumn::make('stock_qty')->label('Stok')->sortable()
                    ->formatStateUsing(fn ($state, Item $record) => Fmt::qty($state).' '.$record->stockUnit?->code)
                    ->color(fn ($state, Item $record) => (float) $state < (float) $record->min_stock ? 'danger' : null)
                    ->default(0),
                TextColumn::make('min_stock')->label('Min')
                    ->formatStateUsing(fn ($state) => Fmt::qty($state))->toggleable(),
                TextColumn::make('last_cost')->label('Harga terakhir')
                    ->formatStateUsing(fn ($state, Item $record) => Fmt::rp($state, 2).' / '.$record->stockUnit?->code),
                IconColumn::make('is_active')->label('Aktif')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(Item::TYPES),
                SelectFilter::make('item_category_id')->label('Kategori')->relationship('category', 'name'),
                Filter::make('below_min')->label('Di bawah stok minimum')
                    ->query(fn (Builder $query) => $query->whereRaw('(select coalesce(sum(qty),0) from stock_lots where stock_lots.item_id = items.id) < items.min_stock')),
            ])
            ->recordActions([EditAction::make()]);
    }
}
