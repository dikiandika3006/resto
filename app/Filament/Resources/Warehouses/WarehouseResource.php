<?php

namespace App\Filament\Resources\Warehouses;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\Warehouses\Pages\ManageWarehouses;
use App\Models\Outlet;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WarehouseResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = Warehouse::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 80;

    protected static ?string $modelLabel = 'gudang';

    protected static ?string $pluralModelLabel = 'Gudang & lokasi';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Gudang];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('outlet_id')->label('Outlet')->relationship('outlet', 'name')
                ->default(fn () => Outlet::query()->orderBy('id')->value('id'))->required(),
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required(),
            Select::make('type')->label('Jenis')->options(Warehouse::TYPES)->required(),
            TextInput::make('temperature_c')->label('Suhu')->numeric()->suffix('°C'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('type')->label('Jenis')->formatStateUsing(fn ($state) => Warehouse::TYPES[$state] ?? $state),
                TextColumn::make('temperature_c')->label('Suhu')->suffix(' °C'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWarehouses::route('/')];
    }
}
