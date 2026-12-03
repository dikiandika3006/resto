<?php

namespace App\Filament\Resources\Suppliers;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\Suppliers\Pages\ManageSuppliers;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SupplierResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = Supplier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Truck;

    protected static string|UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'supplier';

    protected static ?string $pluralModelLabel = 'Supplier';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Gudang];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required(),
            Select::make('type')->label('Jenis')->options(Supplier::TYPES)->default('distributor')->required(),
            TextInput::make('phone')->label('Telepon')->tel(),
            TextInput::make('payment_term_days')->label('Termin bayar')->numeric()->suffix('hari')->default(0)
                ->helperText('0 = tunai'),
            Toggle::make('is_active')->label('Aktif')->default(true),
            Textarea::make('address')->label('Alamat')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => Supplier::TYPES[$state] ?? $state),
                TextColumn::make('phone')->label('Telepon'),
                TextColumn::make('payment_term_days')->label('Termin')->suffix(' hari'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([SelectFilter::make('type')->label('Jenis')->options(Supplier::TYPES)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSuppliers::route('/')];
    }
}
