<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
use App\Support\MenuIcon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_icon_is_guessed_from_name_and_category(): void
    {
        $this->assertSame('🍗', MenuIcon::forMenu('Nasi Ayam Geprek'));
        $this->assertSame('☕', MenuIcon::forMenu('Es Kopi Susu Gula Aren'));
        $this->assertSame('🍜', MenuIcon::forMenu('Mie Goreng Jawa'));
        $this->assertSame('🥤', MenuIcon::forMenu('Sesuatu Baru', 'Minuman'));
        $this->assertSame('🍽️', MenuIcon::forMenu('Sesuatu Baru'));
    }

    public function test_avatar_is_generated_locally(): void
    {
        $avatar = (new InitialsAvatarProvider)->get(new User(['name' => 'Diki Andika']));

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $avatar);
        $this->assertStringContainsString('>DA<', base64_decode(substr($avatar, strlen('data:image/svg+xml;base64,'))));
    }

    public function test_panel_uses_egao_logo_favicon_and_local_avatar(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);

        $this->actingAs($owner)->get('/admin')
            ->assertOk()
            ->assertSee('egao-logo.svg', false)
            ->assertSee('egao-favicon.svg', false)
            ->assertDontSee('ui-avatars.com', false);
    }
}
