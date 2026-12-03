<?php

namespace App\Filament\Resources\Menus\Schemas;

use App\Models\Menu;
use App\Services\CostingService;
use App\Support\Fmt;
use App\Support\MenuIcon;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Menu')->columns(2)->schema([
                TextInput::make('code')->label('Kode')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama')->required(),
                Select::make('menu_category_id')->label('Kategori')->relationship('category', 'name')->preload()
                    ->createOptionForm([TextInput::make('name')->label('Nama')->required()]),
                Select::make('recipe_id')->label('Resep')
                    ->relationship('recipe', 'name', fn ($query) => $query->where('type', 'menu'))
                    ->preload()->searchable()
                    ->helperText('Resep menentukan HPP dan stok yang terpotong saat menu terjual.'),
                Select::make('station')->label('Stasiun dapur')->options(Menu::STATIONS),
                Toggle::make('is_active')->label('Aktif dijual')->default(true),
                Select::make('modifiers')->label('Modifier / add-on')->relationship('modifiers', 'name')
                    ->multiple()->preload()->columnSpanFull(),
                TextInput::make('icon')->label('Ikon (emoji)')->maxLength(16)
                    ->placeholder(fn ($get) => MenuIcon::forMenu($get('name')))
                    ->helperText('Tampil di layar kasir kalau menu belum punya foto. Kosongkan untuk ikon otomatis. Di Windows tekan Win + . untuk memilih emoji.'),
                FileUpload::make('image')->label('Foto')->image()->directory('menus')->columnSpanFull(),
            ]),
            Section::make('Harga per kanal')
                ->description('Harga bisa beda per kanal, misal harga ojol lebih tinggi untuk menutup komisi.')
                ->schema([
                    Repeater::make('prices')->hiddenLabel()->relationship()
                        ->table([
                            TableColumn::make('Kanal'),
                            TableColumn::make('Harga'),
                        ])
                        ->schema([
                            Select::make('channel_id')->hiddenLabel()->relationship('channel', 'name')->required()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                            TextInput::make('price')->hiddenLabel()->numeric()->prefix('Rp')->required()->minValue(0),
                        ])
                        ->addActionLabel('Tambah harga kanal')
                        ->defaultItems(1),
                ]),
            Section::make('HPP & food cost')->columns(4)
                ->visible(fn (?Menu $record) => $record?->recipe_id !== null)
                ->schema([
                    TextEntry::make('hpp')->label('HPP per porsi')
                        ->state(fn (Menu $record) => Fmt::rp(self::summary($record)['hpp'])),
                    TextEntry::make('price_dine_in')->label('Harga dine-in')
                        ->state(fn (Menu $record) => Fmt::rp(self::summary($record)['price'])),
                    TextEntry::make('margin')->label('Margin')
                        ->state(fn (Menu $record) => Fmt::rp(self::summary($record)['margin'])),
                    TextEntry::make('food_cost')->label('Food cost')
                        ->state(fn (Menu $record) => Fmt::pct(self::summary($record)['food_cost_percent']))
                        ->badge()
                        ->color(fn (Menu $record) => self::summary($record)['over_target'] ? 'danger' : 'success'),
                ]),
        ]);
    }

    /** @return array<string, mixed> */
    private static function summary(Menu $menu): array
    {
        static $cache = [];

        return $cache[$menu->id] ??= rescue(
            fn () => app(CostingService::class)->menuSummary($menu),
            ['hpp' => null, 'price' => null, 'margin' => null, 'food_cost_percent' => null, 'over_target' => false],
            false,
        );
    }
}
