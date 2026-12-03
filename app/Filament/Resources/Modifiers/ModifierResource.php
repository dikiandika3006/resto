<?php

namespace App\Filament\Resources\Modifiers;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\Modifiers\Pages\CreateModifier;
use App\Filament\Resources\Modifiers\Pages\EditModifier;
use App\Filament\Resources\Modifiers\Pages\ListModifiers;
use App\Models\Modifier;
use App\Support\Fmt;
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

class ModifierResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = Modifier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Sparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Menu & resep';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'modifier';

    protected static ?string $pluralModelLabel = 'Modifier / add-on';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Dapur];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->helperText('Contoh: Extra telur, Level pedas 3, Porsi jumbo'),
            TextInput::make('price')->label('Tambahan harga')->numeric()->prefix('Rp')->default(0),
            Select::make('recipe_id')->label('Resep tambahan')->relationship('recipe', 'name')->preload()->searchable()
                ->helperText('Bahan yang ikut terpotong, misal extra telur = 1 butir telur. Kosongkan kalau tidak memakai bahan.'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('price')->label('Harga')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('recipe.name')->label('Resep')->placeholder('-'),
                TextColumn::make('menus_count')->label('Dipakai di menu')->counts('menus'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListModifiers::route('/'),
            'create' => CreateModifier::route('/create'),
            'edit' => EditModifier::route('/{record}/edit'),
        ];
    }
}
