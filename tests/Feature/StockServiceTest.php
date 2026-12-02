<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private Item $item;

    private Warehouse $wh;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        $this->wh = Warehouse::where('code', 'CHL')->first();
        $this->item = Item::create([
            'code' => 'AYM', 'name' => 'Ayam', 'type' => 'bahan_baku',
            'stock_unit_id' => 1, 'purchase_to_stock' => 1000,
        ]);
        $this->stock = app(StockService::class);
    }

    public function test_issue_takes_oldest_lot_first_and_costs_by_lot_price(): void
    {
        $this->stock->receive($this->item, $this->wh->id, 1000, 35, 'penerimaan', date: '2026-12-01');
        $this->stock->receive($this->item, $this->wh->id, 1000, 40, 'penerimaan', date: '2026-12-02');

        $result = $this->stock->issue($this->item, $this->wh->id, 1500, 'penjualan');

        // 1000 g × 35 + 500 g × 40
        $this->assertEqualsWithDelta(55000, $result['total_cost'], 0.001);
        $this->assertCount(2, $result['lines']);
        $this->assertEqualsWithDelta(500, $this->item->stockQty(), 0.001);
        $this->assertSame(4, StockMovement::count());
        $this->assertEqualsWithDelta(-1500, (float) StockMovement::where('type', 'penjualan')->sum('qty'), 0.001);
    }

    public function test_issue_fails_without_enough_stock_and_changes_nothing(): void
    {
        $this->stock->receive($this->item, $this->wh->id, 100, 35, 'penerimaan');

        $this->expectException(InsufficientStockException::class);

        try {
            $this->stock->issue($this->item, $this->wh->id, 150, 'penjualan');
        } finally {
            $this->assertEqualsWithDelta(100, $this->item->stockQty(), 0.001);
            $this->assertSame(1, StockMovement::count());
        }
    }

    public function test_fifo_cost_falls_back_to_last_cost_when_stock_is_short(): void
    {
        $this->stock->receive($this->item, $this->wh->id, 100, 30, 'penerimaan');
        $this->item->refresh();

        // 100 × 30 dari lot + 50 × 30 (last_cost) untuk kekurangannya
        $this->assertEqualsWithDelta(4500, $this->stock->fifoCost($this->item, 150), 0.001);
        $this->assertEqualsWithDelta(3000, $this->stock->stockValue($this->item->id), 0.001);
    }

    public function test_receive_sets_expiry_from_shelf_life(): void
    {
        $this->item->update(['shelf_life_days' => 3]);

        $lot = $this->stock->receive($this->item, $this->wh->id, 10, 1, 'penerimaan', date: '2026-12-02');

        $this->assertSame('2026-12-05', $lot->expiry_date->toDateString());
    }
}
