<?php

namespace App\Filament\Resources\Channels;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\Channels\Pages\ManageChannels;
use App\Models\Channel;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ChannelResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = Channel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Signal;

    protected static string|UnitEnum|null $navigationGroup = 'Menu & resep';

    protected static ?int $navigationSort = 80;

    protected static ?string $modelLabel = 'kanal penjualan';

    protected static ?string $pluralModelLabel = 'Kanal penjualan';

    protected static function allowedRoles(): array
    {
        return [Role::Manager];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true)
                ->helperText('Contoh: dine_in, takeaway, gofood'),
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('commission_percent')->label('Komisi')->numeric()->suffix('%')->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode'),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('commission_percent')->label('Komisi')->suffix(' %'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageChannels::route('/')];
    }
}
