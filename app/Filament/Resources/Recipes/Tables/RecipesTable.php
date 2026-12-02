<?php

namespace App\Filament\Resources\Recipes\Tables;

use App\Models\Recipe;
use App\Services\CostingService;
use App\Support\Fmt;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('lines')->with('outputItem.stockUnit'))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => Recipe::TYPES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'wip' ? 'warning' : 'primary'),
                TextColumn::make('lines_count')->label('Bahan'),
                TextColumn::make('yield_qty')->label('Hasil')
                    ->formatStateUsing(fn ($state, Recipe $r) => Fmt::qty($state).' '.($r->type === 'wip' ? $r->outputItem?->stockUnit?->code : 'porsi')),
                TextColumn::make('hpp')->label('HPP per satuan hasil')
                    ->state(function (Recipe $record) {
                        try {
                            return app(CostingService::class)->recipeUnitCost($record);
                        } catch (\Throwable) {
                            return null;
                        }
                    })
                    ->formatStateUsing(fn ($state, Recipe $r) => Fmt::rp($state, $r->type === 'wip' ? 2 : 0)),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([SelectFilter::make('type')->label('Jenis')->options(Recipe::TYPES)])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()->label('Duplikat')
                    ->mutateRecordDataUsing(fn (array $data) => [...$data, 'code' => $data['code'].'-COPY', 'name' => $data['name'].' (salinan)'])
                    ->after(function (Recipe $replica, Recipe $record) {
                        foreach ($record->lines as $line) {
                            $replica->lines()->create($line->only(['item_id', 'qty', 'item_yield_percent', 'notes', 'sort']));
                        }
                    }),
            ]);
    }
}
