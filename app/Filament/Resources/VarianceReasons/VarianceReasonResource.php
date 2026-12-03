<?php

namespace App\Filament\Resources\VarianceReasons;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\VarianceReasons\Pages\ManageVarianceReasons;
use App\Models\VarianceReason;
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

class VarianceReasonResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = VarianceReason::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Scale;

    protected static string|UnitEnum|null $navigationGroup = 'Master data';

    protected static ?int $navigationSort = 92;

    protected static ?string $modelLabel = 'alasan selisih stok';

    protected static ?string $pluralModelLabel = 'Alasan selisih stok';

    protected static function allowedRoles(): array
    {
        return [Role::Manager];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVarianceReasons::route('/')];
    }
}
