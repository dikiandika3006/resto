<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Modifier;
use App\Models\Recipe;
use App\Models\StockOpening;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockOpeningService;
use Illuminate\Database\Seeder;

/** Contoh data: bahan, WIP, resep bertingkat, menu, dan saldo awal stok. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Item::query()->exists()) {
            return;
        }

        $u = Unit::pluck('id', 'code');
        $c = ItemCategory::pluck('id', 'name');
        $w = Warehouse::pluck('id', 'code');

        $item = fn (string $code, string $name, string $type, string $cat, string $stockUnit, ?string $buyUnit, float $conv, ?int $life, float $min, string $wh, float $cost) => Item::create([
            'code' => $code, 'name' => $name, 'type' => $type, 'item_category_id' => $c[$cat],
            'stock_unit_id' => $u[$stockUnit], 'purchase_unit_id' => $buyUnit ? $u[$buyUnit] : null,
            'purchase_to_stock' => $conv, 'shelf_life_days' => $life, 'min_stock' => $min,
            'default_warehouse_id' => $w[$wh], 'last_cost' => $cost,
        ]);

        $ayam = $item('BB-AYM-PH', 'Ayam paha', 'bahan_baku', 'Protein', 'g', 'kg', 1000, 3, 5000, 'CHL', 38);
        $tepung = $item('BB-TPG-BMB', 'Tepung bumbu', 'bahan_baku', 'Bumbu kering', 'g', 'pak', 1000, 180, 2000, 'GDK', 20);
        $minyak = $item('BB-MYK', 'Minyak goreng', 'bahan_baku', 'Minyak & lemak', 'ml', 'jrg', 18000, 365, 10000, 'GDK', 18);
        $cabai = $item('BB-CBR', 'Cabai rawit', 'bahan_baku', 'Bumbu segar', 'g', 'kg', 1000, 5, 1000, 'CHL', 60);
        $bawang = $item('BB-BWP', 'Bawang putih', 'bahan_baku', 'Bumbu segar', 'g', 'kg', 1000, 30, 1000, 'GDK', 35);
        $garam = $item('BB-GRM', 'Garam', 'bahan_baku', 'Bumbu kering', 'g', 'pak', 500, 365, 500, 'GDK', 8);
        $beras = $item('BB-BRS', 'Beras', 'bahan_baku', 'Karbohidrat', 'g', 'karung', 25000, 180, 25000, 'GDK', 14);
        $telur = $item('BB-TLR', 'Telur ayam', 'bahan_baku', 'Protein', 'butir', 'pak', 30, 14, 60, 'GDK', 2200);
        $box = $item('KM-BOX', 'Box + sendok', 'kemasan', 'Kemasan', 'set', 'dus', 100, null, 200, 'GDK', 1500);
        $sambal = $item('WIP-SBW', 'Sambal bawang', 'wip', 'Setengah jadi', 'g', null, 1, 2, 500, 'CHL', 0);
        $nasi = $item('WIP-NSI', 'Nasi putih', 'wip', 'Setengah jadi', 'g', null, 1, 1, 3000, 'DPR', 0);

        $recipe = function (string $code, string $name, string $type, ?Item $output, float $yieldQty, float $stdYield, array $lines) {
            $r = Recipe::create([
                'code' => $code, 'name' => $name, 'type' => $type, 'output_item_id' => $output?->id,
                'yield_qty' => $yieldQty, 'standard_yield_percent' => $stdYield,
            ]);
            foreach ($lines as $i => [$item, $qty, $yield]) {
                $r->lines()->create(['item_id' => $item->id, 'qty' => $qty, 'item_yield_percent' => $yield, 'sort' => $i]);
            }

            return $r;
        };

        // WIP: 1 batch sambal bawang = 1.000 g
        $recipe('R-WIP-SBW', 'Sambal bawang (batch 1 kg)', 'wip', $sambal, 1000, 85, [
            [$cabai, 500, 90], [$bawang, 250, 85], [$minyak, 300, 100], [$garam, 20, 100],
        ]);
        // WIP: 1 batch nasi = 2.200 g dari 1 kg beras
        $recipe('R-WIP-NSI', 'Nasi putih (batch 1 kg beras)', 'wip', $nasi, 2200, 220, [
            [$beras, 1000, 100],
        ]);

        $rGeprek = $recipe('R-MN-GPK', 'Nasi Ayam Geprek', 'menu', null, 1, 100, [
            [$ayam, 120, 75], [$tepung, 30, 100], [$minyak, 40, 100], [$sambal, 30, 100], [$nasi, 200, 100], [$box, 1, 100],
        ]);
        $rTelur = $recipe('R-MD-TLR', 'Extra telur', 'menu', null, 1, 100, [[$telur, 1, 100], [$minyak, 15, 100]]);

        $cat = MenuCategory::create(['name' => 'Makanan', 'sort' => 1]);
        MenuCategory::create(['name' => 'Minuman', 'sort' => 2]);

        $menu = Menu::create([
            'code' => 'MN-GPK', 'name' => 'Nasi Ayam Geprek', 'menu_category_id' => $cat->id,
            'recipe_id' => $rGeprek->id, 'station' => 'goreng',
        ]);
        foreach (Channel::all() as $ch) {
            $menu->prices()->create([
                'channel_id' => $ch->id,
                'price' => in_array($ch->code, ['dine_in', 'takeaway']) ? 25000 : 31000,
            ]);
        }

        $extra = Modifier::create(['name' => 'Extra telur', 'price' => 4000, 'recipe_id' => $rTelur->id]);
        $menu->modifiers()->attach($extra);

        Supplier::create(['code' => 'SUP-PSR', 'name' => 'Pasar Induk', 'type' => 'pasar']);
        Supplier::create(['code' => 'SUP-AYM', 'name' => 'Agen Ayam Segar', 'type' => 'agen', 'payment_term_days' => 7]);

        // Saldo awal stok
        foreach ([
            'GDK' => [[$tepung, 5000, 20], [$minyak, 36000, 18], [$bawang, 3000, 35], [$garam, 1000, 8], [$beras, 50000, 14], [$telur, 90, 2200], [$box, 300, 1500]],
            'CHL' => [[$ayam, 10000, 38], [$cabai, 2000, 60]],
        ] as $wh => $rows) {
            $opening = StockOpening::create([
                'number' => StockOpening::nextNumber(), 'date' => now()->toDateString(), 'warehouse_id' => $w[$wh],
            ]);
            foreach ($rows as [$it, $qty, $cost]) {
                $opening->items()->create(['item_id' => $it->id, 'qty' => $qty, 'unit_cost' => $cost]);
            }
            app(StockOpeningService::class)->post($opening);
        }
    }
}
