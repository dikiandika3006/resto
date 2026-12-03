<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MasterDataSeeder::class, DemoSeeder::class]);
    }

    public function test_owner_can_open_every_admin_page(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);

        foreach (['', '/items', '/recipes', '/recipes/1/edit', '/menus', '/menus/1/edit', '/stock-lots',
            '/stock-movements', '/stock-openings', '/settings', '/users', '/kasir', '/sales', '/cash-shifts', '/payment-methods'] as $path) {
            $this->actingAs($owner)->get('/admin'.$path)->assertOk();
        }
    }

    public function test_cashier_cannot_open_inventory_or_settings(): void
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);

        foreach (['/items', '/stock-movements', '/settings', '/users'] as $path) {
            $this->actingAs($kasir)->get('/admin'.$path)->assertForbidden();
        }
    }

    public function test_cashier_can_open_pos_and_own_sales(): void
    {
        $kasir = User::factory()->create(['role' => Role::Kasir]);

        foreach (['', '/kasir', '/sales', '/cash-shifts'] as $path) {
            $this->actingAs($kasir)->get('/admin'.$path)->assertOk();
        }
    }

    public function test_receipt_requires_login(): void
    {
        $this->get('/struk/1')->assertRedirect('/admin/login');
    }

    public function test_inactive_user_cannot_enter_panel(): void
    {
        $user = User::factory()->create(['role' => Role::Owner, 'is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
