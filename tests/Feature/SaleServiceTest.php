<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\InsufficientStockException;
use App\Models\CashShift;
use App\Models\Channel;
use App\Models\Item;
use App\Models\Menu;
use App\Models\Modifier;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\SaleService;
use App\Services\ShiftService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private Menu $geprek;

    private Channel $dineIn;

    private int $tunai;

    private int $qris;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MasterDataSeeder::class, DemoSeeder::class]);
        $this->kasir = User::factory()->create(['role' => Role::Kasir]);
        $this->actingAs($this->kasir);
        $this->geprek = Menu::where('code', 'MN-GPK')->first();
        $this->dineIn = Channel::where('code', 'dine_in')->first();
        $this->tunai = PaymentMethod::where('code', 'tunai')->value('id');
        $this->qris = PaymentMethod::where('code', 'qris')->value('id');
    }

    private function checkout(array $cart, array $payments, array $meta = [], ?CashShift $shift = null)
    {
        return app(SaleService::class)->checkout($cart, $this->dineIn, $payments, $this->kasir, $shift, $meta);
    }

    public function test_checkout_backflushes_recipe_and_exploding_wip_without_stock(): void
    {
        $ayam = Item::where('code', 'BB-AYM-PH')->first();
        $beras = Item::where('code', 'BB-BRS')->first();
        $ayamBefore = $ayam->stockQty();
        $berasBefore = $beras->stockQty();

        $sale = $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 2]], [['payment_method_id' => $this->tunai, 'amount' => 50000]]);

        $this->assertSame('paid', $sale->status);
        $this->assertEquals(50000, (float) $sale->total);
        // 2 porsi × 120 g ÷ 75 % = 320 g ayam
        $this->assertEqualsWithDelta($ayamBefore - 320, $ayam->stockQty(), 0.01);
        // nasi WIP belum ada stok → dipotong dari beras: 2 × 200 g nasi × (1000 g beras / 2200 g nasi)
        $this->assertEqualsWithDelta($berasBefore - 400 * 1000 / 2200, $beras->stockQty(), 0.01);
        $this->assertGreaterThan(10000, (float) $sale->items->first()->hpp_snapshot);
        $this->assertEqualsWithDelta((float) $sale->hpp_total, 2 * (float) $sale->items->first()->hpp_snapshot, 0.01);
    }

    public function test_tax_service_and_rounding_follow_settings(): void
    {
        Setting::current()->update(['tax_percent' => 10, 'service_percent' => 5, 'tax_on_service' => true, 'rounding' => 500]);

        $sale = $this->checkout(
            [['menu_id' => $this->geprek->id, 'qty' => 1]],
            [['payment_method_id' => $this->tunai, 'amount' => 30000]],
            ['discount' => 1000],
        );

        // dasar 24.000, service 1.200, PB1 10 % × 25.200 = 2.520 → 27.720 dibulatkan 27.500
        $this->assertEquals(1200, (float) $sale->service);
        $this->assertEquals(2520, (float) $sale->tax);
        $this->assertEquals(27500, (float) $sale->total);
        $this->assertEquals(-220, (float) $sale->rounding);
        $this->assertEquals(2500, (float) $sale->change);
    }

    public function test_modifier_recipe_is_also_deducted(): void
    {
        $telur = Item::where('code', 'BB-TLR')->first();
        $before = $telur->stockQty();
        $extra = Modifier::where('name', 'Extra telur')->first();

        $sale = $this->checkout(
            [['menu_id' => $this->geprek->id, 'qty' => 3, 'modifier_ids' => [$extra->id]]],
            [['payment_method_id' => $this->qris, 'amount' => 87000]],
        );

        $this->assertEquals(87000, (float) $sale->total);
        $this->assertEqualsWithDelta($before - 3, $telur->stockQty(), 0.001);
    }

    public function test_underpayment_and_non_cash_change_are_rejected(): void
    {
        try {
            $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 1]], [['payment_method_id' => $this->tunai, 'amount' => 20000]]);
            $this->fail('Harus gagal');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 1]], [['payment_method_id' => $this->qris, 'amount' => 30000]]);
    }

    public function test_insufficient_stock_rolls_back_whole_sale(): void
    {
        $movementsBefore = StockMovement::count();

        try {
            $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 500]], [['payment_method_id' => $this->tunai, 'amount' => 12500000]]);
            $this->fail('Harus gagal');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('Ayam paha', $e->getMessage());
        }

        $this->assertSame(0, Sale::count());
        $this->assertSame($movementsBefore, StockMovement::count());
    }

    public function test_void_returns_stock_to_original_lots(): void
    {
        $ayam = Item::where('code', 'BB-AYM-PH')->first();
        $before = $ayam->stockQty();
        $sale = $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 1]], [['payment_method_id' => $this->tunai, 'amount' => 25000]]);

        app(SaleService::class)->void($sale, $this->kasir, 'Salah input');

        $this->assertSame('void', $sale->fresh()->status);
        $this->assertEqualsWithDelta($before, $ayam->stockQty(), 0.001);

        $this->expectException(\RuntimeException::class);
        app(SaleService::class)->void($sale->fresh(), $this->kasir, 'lagi');
    }

    public function test_shift_close_computes_expected_cash_and_difference(): void
    {
        $shifts = app(ShiftService::class);
        $shift = $shifts->open($this->kasir, 200000);

        $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 1]], [['payment_method_id' => $this->tunai, 'amount' => 50000]], [], $shift); // kembali 25.000
        $this->checkout([['menu_id' => $this->geprek->id, 'qty' => 1]], [['payment_method_id' => $this->qris, 'amount' => 25000]], [], $shift);

        $closed = $shifts->close($shift, 224000);

        // 200.000 + 50.000 − 25.000 kembalian = 225.000 (QRIS tidak masuk laci)
        $this->assertEquals(225000, (float) $closed->expected_cash);
        $this->assertEquals(-1000, (float) $closed->difference);
        $this->assertNull(CashShift::openFor($this->kasir));
    }
}
