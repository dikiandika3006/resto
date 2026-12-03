<?php

namespace App\Filament\Resources\ItemCategories;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\ItemCategories\Pages\ManageItemCategories;
use App\Models\ItemCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ItemCategoryResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = ItemCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Tag;

    protected static string|UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'kategori bahan';

    protected static ?string $pluralModelLabel = 'Kategori bahan';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Gudang];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->unique(ignoreRecord: true),
            TextInput::make('variance_tolerance_percent')->label('Toleransi selisih opname')
                ->numeric()->suffix('%')->default(2)->required()
                ->helperText('Selisih opname di atas batas ini butuh persetujuan pemilik.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('variance_tolerance_percent')->label('Toleransi selisih')->suffix(' %'),
                TextColumn::make('items_count')->label('Jumlah bahan')->counts('items'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageItemCategories::route('/')];
    }
}
