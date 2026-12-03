<?php

namespace App\Filament\Widgets;

use App\Enums\Role;
use App\Models\Item;
use App\Models\Menu;
use App\Models\StockLot;
use App\Models\User;
use App\Services\CostingService;
use App\Services\StockService;
use App\Support\Fmt;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InventoryOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Manager, Role::Gudang, Role::Dapur);
    }

    protected function getStats(): array
    {
        $belowMin = Item::query()->active()
            ->whereRaw('(select coalesce(sum(qty),0) from stock_lots where stock_lots.item_id = items.id) < items.min_stock')
            ->count();

        $expiring = StockLot::query()->where('qty', '>', 0)->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(3))->count();

        $costing = app(CostingService::class);
        $overTarget = Menu::query()->where('is_active', true)->whereNotNull('recipe_id')->with(['recipe', 'prices'])->get()
            ->filter(fn (Menu $m) => rescue(fn () => $costing->menuSummary($m)['over_target'], false, false))
            ->count();

        return [
            Stat::make('Nilai stok', Fmt::rp(app(StockService::class)->stockValue()))
                ->description('Sisa lot × harga beli (FIFO)'),
            Stat::make('Bahan di bawah minimum', $belowMin)
                ->color($belowMin ? 'danger' : 'success')
                ->description($belowMin ? 'Perlu belanja' : 'Aman'),
            Stat::make('Lot kedaluwarsa ≤ 3 hari', $expiring)
                ->color($expiring ? 'warning' : 'success')
                ->description('Pakai duluan atau catat waste'),
            Stat::make('Menu di atas target food cost', $overTarget)
                ->color($overTarget ? 'danger' : 'success')
                ->description('Cek harga jual atau resep'),
        ];
    }
}
