<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Models\Menu;
use App\Services\CostingService;
use App\Support\Fmt;
use App\Support\MenuIcon;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        $summary = function (Menu $menu): array {
            static $cache = [];

            return $cache[$menu->id] ??= rescue(
                fn () => app(CostingService::class)->menuSummary($menu),
                ['hpp' => null, 'price' => null, 'margin' => null, 'food_cost_percent' => null, 'over_target' => false],
                false,
            );
        };

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'recipe', 'prices']))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable()
                    ->formatStateUsing(fn ($state, Menu $record) => ($record->icon ?: MenuIcon::forMenu($state, $record->category?->name)).'  '.$state),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('price')->label('Harga dine-in')
                    ->state(fn (Menu $r) => $summary($r)['price'])->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('hpp')->label('HPP')
                    ->state(fn (Menu $r) => $summary($r)['hpp'])->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->placeholder('Belum ada resep'),
                TextColumn::make('food_cost')->label('Food cost')
                    ->state(fn (Menu $r) => $summary($r)['food_cost_percent'])
                    ->formatStateUsing(fn ($state) => Fmt::pct($state))
                    ->badge()
                    ->color(fn (Menu $r) => $summary($r)['over_target'] ? 'danger' : 'success'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('menu_category_id')->label('Kategori')->relationship('category', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
