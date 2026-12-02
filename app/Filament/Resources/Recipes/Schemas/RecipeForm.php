<?php

namespace App\Filament\Resources\Recipes\Schemas;

use App\Models\Item;
use App\Models\Recipe;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class RecipeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Resep')->columns(3)->columnSpanFull()->schema([
                TextInput::make('code')->label('Kode')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama')->required(),
                Select::make('type')->label('Jenis')->options(Recipe::TYPES)->default('menu')->required()->live(),
                Select::make('output_item_id')->label('Hasil (item WIP)')
                    ->relationship('outputItem', 'name', fn ($query) => $query->where('type', 'wip'))
                    ->preload()->searchable()
                    ->visible(fn (Get $get) => $get('type') === 'wip')
                    ->required(fn (Get $get) => $get('type') === 'wip')
                    ->helperText('Item WIP yang dihasilkan resep ini, misal Bumbu dasar merah.'),
                TextInput::make('yield_qty')->label(fn (Get $get) => $get('type') === 'wip' ? 'Hasil per batch (satuan stok WIP)' : 'Jumlah porsi')
                    ->numeric()->default(1)->required()->minValue(0.0001)
                    ->helperText(fn (Get $get) => $get('type') === 'wip'
                        ? 'Contoh: 1 batch sambal = 1000 g. HPP per gram = total biaya ÷ hasil.'
                        : 'Biasanya 1. Isi lebih dari 1 kalau takaran di bawah untuk beberapa porsi.'),
                TextInput::make('standard_yield_percent')->label('Yield masak standar')->numeric()->suffix('%')->default(100)
                    ->visible(fn (Get $get) => $get('type') === 'wip')
                    ->helperText('Hasil ÷ total bahan masuk, untuk dibandingkan saat batch masak.'),
                Toggle::make('is_active')->label('Aktif')->default(true),
                TextInput::make('version')->label('Versi')->numeric()->default(1),
                Textarea::make('notes')->label('Catatan / cara masak')->columnSpanFull(),
            ]),
            Section::make('Bahan')->columnSpanFull()
                ->description('Takaran bersih dalam satuan stok bahan. Yield bahan untuk bahan yang menyusut saat dibersihkan, misal ayam utuh ke bersih 75 %.')
                ->schema([
                    Repeater::make('lines')->hiddenLabel()->relationship()->orderColumn('sort')
                        ->table([
                            TableColumn::make('Bahan')->width('40%'),
                            TableColumn::make('Takaran bersih'),
                            TableColumn::make('Yield bahan'),
                            TableColumn::make('Catatan'),
                        ])
                        ->schema([
                            Select::make('item_id')->hiddenLabel()->required()->searchable()
                                ->options(fn () => Item::query()->active()->with('stockUnit')->orderBy('name')->get()
                                    ->mapWithKeys(fn (Item $i) => [$i->id => "{$i->name} ({$i->stockUnit?->code})"]))
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                            TextInput::make('qty')->hiddenLabel()->numeric()->required()->minValue(0.0001),
                            TextInput::make('item_yield_percent')->hiddenLabel()->numeric()->default(100)->suffix('%')
                                ->minValue(1)->maxValue(100)->required(),
                            TextInput::make('notes')->hiddenLabel(),
                        ])
                        ->addActionLabel('Tambah bahan')
                        ->defaultItems(1),
                ]),
            Section::make('Rincian HPP (harga FIFO)')->columnSpanFull()
                ->visible(fn (?Recipe $record) => $record !== null)
                ->description('Dihitung dari resep yang tersimpan. Simpan dulu untuk melihat angka terbaru.')
                ->schema([
                    View::make('filament.components.recipe-cost'),
                ]),
        ]);
    }
}
