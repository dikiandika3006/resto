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
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\StockOpeningService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Contoh menu resto (makanan, camilan, minuman) lengkap dengan bahan, resep, harga per kanal, dan stok awal.
 * Aman dijalankan berulang: data yang sudah ada (berdasarkan kode) tidak dibuat ulang.
 *
 *   php artisan db:seed --class=SampleMenuSeeder
 */
class SampleMenuSeeder extends Seeder
{
    /** @var array<string, Item> */
    private array $items = [];

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedItems();
            $this->seedWip();
            $this->seedMenus();
            $this->seedModifiers();
            $this->seedOpeningStock();
        });
    }

    private function seedItems(): void
    {
        // kode, nama, jenis, kategori, satuan stok, satuan beli, isi, umur simpan, min stok, gudang, harga/satuan stok, stok awal
        $rows = [
            ['BB-AYM-PH', 'Ayam paha', 'bahan_baku', 'Protein', 'g', 'kg', 1000, 3, 5000, 'CHL', 38, 0],
            ['BB-AYM-DD', 'Ayam dada', 'bahan_baku', 'Protein', 'g', 'kg', 1000, 3, 3000, 'CHL', 42, 8000],
            ['BB-TLR', 'Telur ayam', 'bahan_baku', 'Protein', 'butir', 'pak', 30, 14, 60, 'GDK', 2200, 0],
            ['BB-TMP', 'Tempe', 'bahan_baku', 'Protein', 'g', 'pcs', 500, 3, 1000, 'CHL', 16, 3000],
            ['BB-TAH', 'Tahu putih', 'bahan_baku', 'Protein', 'pcs', 'pak', 10, 3, 20, 'CHL', 600, 60],
            ['BB-TPG-BMB', 'Tepung bumbu', 'bahan_baku', 'Bumbu kering', 'g', 'pak', 1000, 180, 2000, 'GDK', 20, 0],
            ['BB-MYK', 'Minyak goreng', 'bahan_baku', 'Minyak & lemak', 'ml', 'jrg', 18000, 365, 10000, 'GDK', 18, 0],
            ['BB-CBR', 'Cabai rawit', 'bahan_baku', 'Bumbu segar', 'g', 'kg', 1000, 5, 1000, 'CHL', 60, 0],
            ['BB-CBM', 'Cabai merah keriting', 'bahan_baku', 'Bumbu segar', 'g', 'kg', 1000, 5, 1000, 'CHL', 45, 2000],
            ['BB-BWP', 'Bawang putih', 'bahan_baku', 'Bumbu segar', 'g', 'kg', 1000, 30, 1000, 'GDK', 35, 0],
            ['BB-BWM', 'Bawang merah', 'bahan_baku', 'Bumbu segar', 'g', 'kg', 1000, 30, 1000, 'GDK', 40, 3000],
            ['BB-GRM', 'Garam', 'bahan_baku', 'Bumbu kering', 'g', 'pak', 500, 365, 500, 'GDK', 8, 0],
            ['BB-KCP', 'Kecap manis', 'bahan_baku', 'Bumbu kering', 'ml', 'pcs', 620, 365, 1000, 'GDK', 32, 3100],
            ['BB-SOT', 'Bumbu soto', 'bahan_baku', 'Bumbu kering', 'g', 'pak', 250, 90, 250, 'GDK', 60, 1000],
            ['BB-MDU', 'Madu', 'bahan_baku', 'Bumbu kering', 'ml', 'pcs', 500, 365, 250, 'GDK', 90, 1000],
            ['BB-BRS', 'Beras', 'bahan_baku', 'Karbohidrat', 'g', 'karung', 25000, 180, 25000, 'GDK', 14, 0],
            ['BB-MIE', 'Mie telur', 'bahan_baku', 'Karbohidrat', 'g', 'pak', 1000, 90, 2000, 'GDK', 28, 5000],
            ['BB-PSG', 'Pisang kepok', 'bahan_baku', 'Sayur & buah', 'pcs', 'ikat', 15, 5, 15, 'GDK', 1200, 45],
            ['BB-KTG', 'Kentang goreng beku', 'bahan_baku', 'Karbohidrat', 'g', 'pak', 1000, 180, 2000, 'FRZ', 35, 5000],
            ['BB-SAW', 'Sawi hijau', 'bahan_baku', 'Sayur & buah', 'g', 'ikat', 250, 3, 500, 'CHL', 20, 1500],
            ['BB-TMT', 'Tomat', 'bahan_baku', 'Sayur & buah', 'g', 'kg', 1000, 7, 500, 'CHL', 18, 1500],
            ['BB-TEH', 'Teh celup', 'bahan_baku', 'Minuman', 'pcs', 'dus', 25, 365, 50, 'GDK', 400, 150],
            ['BB-GLA', 'Gula pasir', 'bahan_baku', 'Minuman', 'g', 'kg', 1000, 365, 2000, 'GDK', 17, 10000],
            ['BB-JRK', 'Jeruk peras', 'bahan_baku', 'Sayur & buah', 'g', 'kg', 1000, 10, 1000, 'CHL', 15, 5000],
            ['BB-KOP', 'Kopi bubuk', 'bahan_baku', 'Minuman', 'g', 'pak', 250, 180, 250, 'GDK', 160, 1000],
            ['BB-SSU', 'Susu UHT', 'bahan_baku', 'Minuman', 'ml', 'dus', 12000, 90, 2000, 'CHL', 18, 6000],
            ['BB-GAR', 'Gula aren cair', 'bahan_baku', 'Minuman', 'ml', 'pcs', 1000, 90, 500, 'GDK', 45, 2000],
            ['BB-SKM', 'Susu kental manis', 'bahan_baku', 'Minuman', 'g', 'pcs', 370, 180, 370, 'GDK', 30, 1480],
            ['BB-ALP', 'Alpukat', 'bahan_baku', 'Sayur & buah', 'g', 'kg', 1000, 4, 1000, 'CHL', 30, 3000],
            ['BB-ES', 'Es batu', 'bahan_baku', 'Minuman', 'g', 'pak', 5000, 30, 5000, 'FRZ', 1, 20000],
            ['BB-AIR', 'Air mineral 600 ml', 'bahan_baku', 'Minuman', 'pcs', 'dus', 24, 365, 24, 'GDK', 2500, 48],
            ['KM-BOX', 'Box + sendok', 'kemasan', 'Kemasan', 'set', 'dus', 100, null, 200, 'GDK', 1500, 0],
            ['KM-GLS', 'Gelas plastik + tutup + sedotan', 'kemasan', 'Kemasan', 'set', 'dus', 100, null, 200, 'GDK', 900, 300],
            ['KM-MGK', 'Mangkuk kertas + sendok', 'kemasan', 'Kemasan', 'set', 'dus', 50, null, 100, 'GDK', 1300, 150],
        ];

        $u = Unit::pluck('id', 'code');
        $c = ItemCategory::pluck('id', 'name');
        $w = Warehouse::pluck('id', 'code');

        foreach ($rows as [$code, $name, $type, $cat, $stockUnit, $buyUnit, $conv, $life, $min, $wh, $cost, $opening]) {
            $item = Item::firstOrCreate(['code' => $code], [
                'name' => $name, 'type' => $type, 'item_category_id' => $c[$cat] ?? null,
                'stock_unit_id' => $u[$stockUnit], 'purchase_unit_id' => $buyUnit ? $u[$buyUnit] : null,
                'purchase_to_stock' => $conv, 'shelf_life_days' => $life, 'min_stock' => $min,
                'default_warehouse_id' => $w[$wh], 'last_cost' => $cost,
            ]);
            $item->setAttribute('opening_qty', $opening);
            $this->items[$code] = $item;
        }
    }

    private function seedWip(): void
    {
        $u = Unit::pluck('id', 'code');
        $c = ItemCategory::pluck('id', 'name');
        $w = Warehouse::pluck('id', 'code');

        $wip = fn (string $code, string $name, int $life, string $wh) => Item::firstOrCreate(['code' => $code], [
            'name' => $name, 'type' => 'wip', 'item_category_id' => $c['Setengah jadi'] ?? null,
            'stock_unit_id' => $u['g'], 'purchase_to_stock' => 1, 'shelf_life_days' => $life,
            'min_stock' => 0, 'default_warehouse_id' => $w[$wh], 'last_cost' => 0,
        ]);

        $this->items['WIP-NSI'] = $wip('WIP-NSI', 'Nasi putih', 1, 'DPR');
        $this->items['WIP-SBW'] = $wip('WIP-SBW', 'Sambal bawang', 2, 'CHL');
        $this->items['WIP-BBM'] = $wip('WIP-BBM', 'Bumbu dasar merah', 5, 'CHL');
        $this->items['WIP-KLD'] = $wip('WIP-KLD', 'Kuah soto', 1, 'DPR');

        $i = $this->items;
        $this->recipe('R-WIP-NSI', 'Nasi putih (batch 1 kg beras)', 'wip', $i['WIP-NSI'], 2200, 220, [[$i['BB-BRS'], 1000, 100]]);
        $this->recipe('R-WIP-SBW', 'Sambal bawang (batch 1 kg)', 'wip', $i['WIP-SBW'], 1000, 85, [
            [$i['BB-CBR'], 500, 90], [$i['BB-BWP'], 250, 85], [$i['BB-MYK'], 300, 100], [$i['BB-GRM'], 20, 100],
        ]);
        $this->recipe('R-WIP-BBM', 'Bumbu dasar merah (batch 1 kg)', 'wip', $i['WIP-BBM'], 1000, 80, [
            [$i['BB-CBM'], 400, 90], [$i['BB-BWM'], 400, 85], [$i['BB-BWP'], 150, 85], [$i['BB-TMT'], 150, 95],
            [$i['BB-MYK'], 150, 100], [$i['BB-GRM'], 20, 100],
        ]);
        $this->recipe('R-WIP-KLD', 'Kuah soto (batch 5 liter)', 'wip', $i['WIP-KLD'], 5000, 85, [
            [$i['BB-AYM-DD'], 500, 100], [$i['BB-SOT'], 150, 100], [$i['BB-BWM'], 100, 85], [$i['BB-GRM'], 30, 100],
        ]);
    }

    private function seedMenus(): void
    {
        $i = $this->items;
        $cats = [];
        foreach (['Makanan' => 1, 'Camilan' => 2, 'Minuman' => 3] as $name => $sort) {
            $cats[$name] = MenuCategory::firstOrCreate(['name' => $name], ['sort' => $sort]);
        }

        // kode, nama, kategori, stasiun, harga dine-in, bahan [item, takaran bersih, yield %]
        $menus = [
            ['MN-GPK', 'Nasi Ayam Geprek', 'Makanan', 'goreng', 25000, [
                [$i['BB-AYM-PH'], 120, 75], [$i['BB-TPG-BMB'], 30, 100], [$i['BB-MYK'], 40, 100],
                [$i['WIP-SBW'], 30, 100], [$i['WIP-NSI'], 200, 100], [$i['KM-BOX'], 1, 100]]],
            ['MN-AGR', 'Nasi Ayam Goreng', 'Makanan', 'goreng', 23000, [
                [$i['BB-AYM-PH'], 120, 75], [$i['BB-TPG-BMB'], 20, 100], [$i['BB-MYK'], 40, 100],
                [$i['WIP-SBW'], 20, 100], [$i['WIP-NSI'], 200, 100], [$i['KM-BOX'], 1, 100]]],
            ['MN-ABM', 'Nasi Ayam Bakar Madu', 'Makanan', 'grill', 28000, [
                [$i['BB-AYM-PH'], 130, 75], [$i['BB-MDU'], 20, 100], [$i['BB-KCP'], 20, 100], [$i['WIP-BBM'], 30, 100],
                [$i['WIP-SBW'], 20, 100], [$i['WIP-NSI'], 200, 100], [$i['KM-BOX'], 1, 100]]],
            ['MN-NGS', 'Nasi Goreng Spesial', 'Makanan', 'goreng', 22000, [
                [$i['WIP-NSI'], 250, 100], [$i['BB-TLR'], 1, 100], [$i['BB-AYM-DD'], 40, 90], [$i['WIP-BBM'], 30, 100],
                [$i['BB-KCP'], 15, 100], [$i['BB-MYK'], 20, 100], [$i['BB-SAW'], 20, 90], [$i['KM-BOX'], 1, 100]]],
            ['MN-MGJ', 'Mie Goreng Jawa', 'Makanan', 'goreng', 22000, [
                [$i['BB-MIE'], 120, 100], [$i['BB-TLR'], 1, 100], [$i['BB-AYM-DD'], 30, 90], [$i['WIP-BBM'], 25, 100],
                [$i['BB-KCP'], 20, 100], [$i['BB-MYK'], 15, 100], [$i['BB-SAW'], 30, 90], [$i['KM-BOX'], 1, 100]]],
            ['MN-SOT', 'Soto Ayam', 'Makanan', 'kuah', 20000, [
                [$i['WIP-KLD'], 350, 100], [$i['BB-AYM-DD'], 60, 90], [$i['BB-TLR'], 1, 100], [$i['WIP-NSI'], 150, 100],
                [$i['KM-MGK'], 1, 100]]],
            ['MN-TTP', 'Nasi Tahu Tempe Penyet', 'Makanan', 'goreng', 16000, [
                [$i['BB-TMP'], 80, 100], [$i['BB-TAH'], 1, 100], [$i['BB-MYK'], 30, 100], [$i['WIP-SBW'], 30, 100],
                [$i['WIP-NSI'], 200, 100], [$i['KM-BOX'], 1, 100]]],
            ['MN-TBL', 'Nasi Telur Balado', 'Makanan', 'goreng', 18000, [
                [$i['BB-TLR'], 2, 100], [$i['WIP-BBM'], 40, 100], [$i['BB-MYK'], 20, 100], [$i['WIP-NSI'], 200, 100],
                [$i['KM-BOX'], 1, 100]]],
            ['CM-PSG', 'Pisang Goreng (3 pcs)', 'Camilan', 'goreng', 12000, [
                [$i['BB-PSG'], 3, 100], [$i['BB-TPG-BMB'], 40, 100], [$i['BB-MYK'], 40, 100]]],
            ['CM-KTG', 'Kentang Goreng', 'Camilan', 'goreng', 15000, [
                [$i['BB-KTG'], 150, 100], [$i['BB-MYK'], 30, 100], [$i['BB-GRM'], 2, 100]]],
            ['CM-TPG', 'Tempe Mendoan (4 pcs)', 'Camilan', 'goreng', 10000, [
                [$i['BB-TMP'], 120, 100], [$i['BB-TPG-BMB'], 40, 100], [$i['BB-MYK'], 40, 100]]],
            ['MI-ETM', 'Es Teh Manis', 'Minuman', 'minuman', 5000, [
                [$i['BB-TEH'], 1, 100], [$i['BB-GLA'], 25, 100], [$i['BB-ES'], 150, 100], [$i['KM-GLS'], 1, 100]]],
            ['MI-THT', 'Teh Manis Hangat', 'Minuman', 'minuman', 4000, [
                [$i['BB-TEH'], 1, 100], [$i['BB-GLA'], 25, 100]]],
            ['MI-EJR', 'Es Jeruk', 'Minuman', 'minuman', 8000, [
                [$i['BB-JRK'], 120, 50], [$i['BB-GLA'], 20, 100], [$i['BB-ES'], 150, 100], [$i['KM-GLS'], 1, 100]]],
            ['MI-KSA', 'Es Kopi Susu Gula Aren', 'Minuman', 'minuman', 18000, [
                [$i['BB-KOP'], 18, 100], [$i['BB-SSU'], 150, 100], [$i['BB-GAR'], 25, 100], [$i['BB-ES'], 150, 100],
                [$i['KM-GLS'], 1, 100]]],
            ['MI-JAL', 'Jus Alpukat', 'Minuman', 'minuman', 18000, [
                [$i['BB-ALP'], 150, 65], [$i['BB-SKM'], 30, 100], [$i['BB-GLA'], 10, 100], [$i['BB-ES'], 150, 100],
                [$i['KM-GLS'], 1, 100]]],
            ['MI-AIR', 'Air Mineral', 'Minuman', 'minuman', 5000, [[$i['BB-AIR'], 1, 100]]],
        ];

        $channels = Channel::all();

        foreach ($menus as [$code, $name, $cat, $station, $price, $lines]) {
            if (Menu::where('code', $code)->exists()) {
                continue;
            }

            $recipe = $this->recipe('R-'.$code, $name, 'menu', null, 1, 100, $lines);
            $menu = Menu::create([
                'code' => $code, 'name' => $name, 'menu_category_id' => $cats[$cat]->id,
                'recipe_id' => $recipe->id, 'station' => $station,
            ]);

            foreach ($channels as $ch) {
                $isOjol = (float) $ch->commission_percent > 0;
                $menu->prices()->create([
                    'channel_id' => $ch->id,
                    // harga ojol dinaikkan ±20 % untuk menutup komisi, dibulatkan ke 500
                    'price' => $isOjol ? ceil($price * 1.2 / 500) * 500 : $price,
                ]);
            }
        }
    }

    private function seedModifiers(): void
    {
        $i = $this->items;

        $mods = [
            ['Extra telur', 4000, [[$i['BB-TLR'], 1, 100], [$i['BB-MYK'], 15, 100]], ['MN-GPK', 'MN-AGR', 'MN-NGS', 'MN-MGJ', 'MN-SOT']],
            ['Extra nasi', 5000, [[$i['WIP-NSI'], 200, 100]], ['MN-GPK', 'MN-AGR', 'MN-ABM', 'MN-TTP', 'MN-TBL', 'MN-SOT']],
            ['Extra sambal', 2000, [[$i['WIP-SBW'], 30, 100]], ['MN-GPK', 'MN-AGR', 'MN-ABM', 'MN-TTP']],
            ['Level pedas +', 0, [[$i['BB-CBR'], 10, 100]], ['MN-GPK', 'MN-NGS', 'MN-MGJ']],
            ['Less sugar', 0, [], ['MI-ETM', 'MI-THT', 'MI-KSA', 'MI-EJR']],
            ['Tanpa es', 0, [], ['MI-ETM', 'MI-EJR', 'MI-KSA', 'MI-JAL']],
        ];

        foreach ($mods as [$name, $price, $lines, $menuCodes]) {
            $mod = Modifier::firstOrCreate(['name' => $name], [
                'price' => $price,
                'recipe_id' => $lines ? $this->recipe('R-MD-'.strtoupper(substr(md5($name), 0, 6)), $name, 'menu', null, 1, 100, $lines)->id : null,
            ]);
            $menuIds = Menu::whereIn('code', $menuCodes)->pluck('id');
            $mod->menus()->syncWithoutDetaching($menuIds);
        }
    }

    private function seedOpeningStock(): void
    {
        $byWarehouse = [];
        foreach ($this->items as $item) {
            $qty = (float) $item->getAttribute('opening_qty');
            if ($qty > 0 && $item->stockQty() <= 0) {
                $byWarehouse[$item->default_warehouse_id][] = $item;
            }
        }

        foreach ($byWarehouse as $warehouseId => $items) {
            $opening = StockOpening::create([
                'number' => StockOpening::nextNumber(),
                'date' => now()->toDateString(),
                'warehouse_id' => $warehouseId,
                'notes' => 'Stok awal contoh menu',
            ]);
            foreach ($items as $item) {
                $opening->items()->create([
                    'item_id' => $item->id,
                    'qty' => $item->getAttribute('opening_qty'),
                    'unit_cost' => $item->last_cost,
                ]);
            }
            app(StockOpeningService::class)->post($opening);
        }
    }

    /** @param  list<array{0: Item, 1: float|int, 2: float|int}>  $lines */
    private function recipe(string $code, string $name, string $type, ?Item $output, float $yieldQty, float $stdYield, array $lines): Recipe
    {
        $existing = Recipe::where('code', $code)->first()
            ?? ($output ? Recipe::where('output_item_id', $output->id)->first() : null);
        if ($existing) {
            return $existing;
        }

        $recipe = Recipe::create([
            'code' => $code, 'name' => $name, 'type' => $type, 'output_item_id' => $output?->id,
            'yield_qty' => $yieldQty, 'standard_yield_percent' => $stdYield,
        ]);
        foreach ($lines as $n => [$item, $qty, $yield]) {
            $recipe->lines()->create(['item_id' => $item->id, 'qty' => $qty, 'item_yield_percent' => $yield, 'sort' => $n]);
        }

        return $recipe;
    }
}
