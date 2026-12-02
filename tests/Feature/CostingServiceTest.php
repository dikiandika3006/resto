<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Menu;
use App\Models\Recipe;
use App\Services\CostingService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_line_cost_uses_item_yield(): void
    {
        $this->seed(MasterDataSeeder::class);
        $ayam = Item::create(['code' => 'A', 'name' => 'Ayam', 'type' => 'bahan_baku', 'stock_unit_id' => 1, 'last_cost' => 38]);
        $recipe = Recipe::create(['code' => 'R1', 'name' => 'Ayam goreng', 'type' => 'menu', 'yield_qty' => 1]);
        $recipe->lines()->create(['item_id' => $ayam->id, 'qty' => 120, 'item_yield_percent' => 75]);

        $breakdown = app(CostingService::class)->recipeBreakdown($recipe);

        // 120 g bersih ÷ 75 % = 160 g stok × Rp 38
        $this->assertEqualsWithDelta(160, $breakdown['lines'][0]['gross_qty'], 0.001);
        $this->assertEqualsWithDelta(6080, $breakdown['unit_cost'], 0.001);
    }

    public function test_nested_wip_recipe_is_costed_from_its_own_recipe(): void
    {
        $this->seed(MasterDataSeeder::class);
        $beras = Item::create(['code' => 'B', 'name' => 'Beras', 'type' => 'bahan_baku', 'stock_unit_id' => 1, 'last_cost' => 14]);
        $nasi = Item::create(['code' => 'N', 'name' => 'Nasi', 'type' => 'wip', 'stock_unit_id' => 1]);
        $rNasi = Recipe::create(['code' => 'RN', 'name' => 'Nasi', 'type' => 'wip', 'output_item_id' => $nasi->id, 'yield_qty' => 2000]);
        $rNasi->lines()->create(['item_id' => $beras->id, 'qty' => 1000]);
        $menu = Recipe::create(['code' => 'RM', 'name' => 'Nasi putih', 'type' => 'menu', 'yield_qty' => 1]);
        $menu->lines()->create(['item_id' => $nasi->id, 'qty' => 200]);

        // 1 g nasi = 14.000 / 2.000 = Rp 7 → 200 g = Rp 1.400
        $this->assertEqualsWithDelta(1400, app(CostingService::class)->recipeUnitCost($menu), 0.001);
    }

    public function test_circular_recipe_is_rejected(): void
    {
        $this->seed(MasterDataSeeder::class);
        $wip = Item::create(['code' => 'W', 'name' => 'Bumbu', 'type' => 'wip', 'stock_unit_id' => 1]);
        $r = Recipe::create(['code' => 'RW', 'name' => 'Bumbu', 'type' => 'wip', 'output_item_id' => $wip->id, 'yield_qty' => 100]);
        $r->lines()->create(['item_id' => $wip->id, 'qty' => 10]);

        $this->expectException(\RuntimeException::class);
        app(CostingService::class)->recipeUnitCost($r);
    }

    public function test_demo_menu_is_flagged_over_food_cost_target(): void
    {
        $this->seed([MasterDataSeeder::class, DemoSeeder::class]);

        $summary = app(CostingService::class)->menuSummary(Menu::where('code', 'MN-GPK')->first());

        $this->assertSame(25000.0, $summary['price']);
        $this->assertGreaterThan(35, $summary['food_cost_percent']);
        $this->assertTrue($summary['over_target']);
    }
}
