<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\Item;
use App\Models\Unit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')->columns(2)->schema([
                TextInput::make('code')->label('Kode')->required()->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama')->required(),
                Select::make('type')->label('Jenis')->options(Item::TYPES)->default('bahan_baku')->required()->live()
                    ->helperText('WIP = bahan setengah jadi yang dimasak sendiri (bumbu dasar, kaldu, sambal, nasi).'),
                Select::make('item_category_id')->label('Kategori')->relationship('category', 'name')
                    ->searchable()->preload()
                    ->createOptionForm([TextInput::make('name')->label('Nama')->required()]),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]),
            Section::make('Satuan & konversi')->columns(3)
                ->description('Bahan dibeli per karung/dus/ikat, tapi disimpan dan dipakai resep dalam satuan stok (gram, ml, pcs).')
                ->schema([
                    Select::make('stock_unit_id')->label('Satuan stok')->relationship('stockUnit', 'code')
                        ->required()->preload()->searchable()->live(),
                    Select::make('purchase_unit_id')->label('Satuan beli')->relationship('purchaseUnit', 'code')
                        ->preload()->searchable()->live(),
                    TextInput::make('purchase_to_stock')->label('Isi 1 satuan beli')->numeric()->default(1)->required()
                        ->minValue(0.0001)
                        ->suffix(fn (Get $get) => Unit::find($get('stock_unit_id'))?->code)
                        ->helperText('Contoh: 1 karung beras = 25000 g'),
                ]),
            Section::make('Stok & biaya')->columns(3)->schema([
                Select::make('default_warehouse_id')->label('Gudang default')->relationship('defaultWarehouse', 'name')->preload(),
                TextInput::make('min_stock')->label('Stok minimum')->numeric()->default(0)
                    ->suffix(fn (Get $get) => Unit::find($get('stock_unit_id'))?->code),
                TextInput::make('shelf_life_days')->label('Umur simpan')->numeric()->suffix('hari')
                    ->helperText('Dipakai untuk tanggal kedaluwarsa otomatis.'),
                TextInput::make('variance_tolerance_percent')->label('Toleransi selisih opname')->numeric()->suffix('%')
                    ->helperText('Kosongkan untuk ikut kategori.'),
                TextInput::make('last_cost')->label('Harga terakhir per satuan stok')->numeric()->prefix('Rp')->default(0)
                    ->helperText('Terisi otomatis dari penerimaan. Dipakai kalau stok kosong.'),
            ]),
        ]);
    }
}
