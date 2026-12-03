<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Channel;
use App\Models\Menu;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\SaleService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\SampleMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampleMenuSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_on_top_of_demo_data(): void
    {
        $this->seed([MasterDataSeeder::class, DemoSeeder::class, SampleMenuSeeder::class]);
        $menus = Menu::count();

        $this->seed(SampleMenuSeeder::class);

        $this->assertGreaterThanOrEqual(15, $menus);
        $this->assertSame($menus, Menu::count());
    }

    public function test_every_sample_menu_can_be_sold(): void
    {
        $this->seed([MasterDataSeeder::class, DemoSeeder::class, SampleMenuSeeder::class]);
        $kasir = User::factory()->create(['role' => Role::Kasir]);
        $this->actingAs($kasir);
        $channel = Channel::where('code', 'dine_in')->first();
        $tunai = PaymentMethod::where('code', 'tunai')->value('id');

        $cart = Menu::all()->map(fn (Menu $m) => ['menu_id' => $m->id, 'qty' => 1])->all();
        $sale = app(SaleService::class)->checkout($cart, $channel, [['payment_method_id' => $tunai, 'amount' => 1000000]], $kasir, null);

        $this->assertCount(count($cart), $sale->items);
        $this->assertGreaterThan(0, (float) $sale->hpp_total);
    }
}
