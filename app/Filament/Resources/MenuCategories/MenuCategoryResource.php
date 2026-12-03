<?php

namespace App\Filament\Resources\MenuCategories;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\MenuCategories\Pages\ManageMenuCategories;
use App\Models\MenuCategory;
use App\Support\MenuIcon;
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

class MenuCategoryResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = MenuCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::RectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Menu & resep';

    protected static ?int $navigationSort = 70;

    protected static ?string $modelLabel = 'kategori menu';

    protected static ?string $pluralModelLabel = 'Kategori menu';

    protected static function allowedRoles(): array
    {
        return [Role::Manager];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->unique(ignoreRecord: true),
            TextInput::make('icon')->label('Ikon (emoji)')->maxLength(16)
                ->placeholder(fn ($get) => MenuIcon::forCategory($get('name')))
                ->helperText('Kosongkan untuk ikon otomatis.'),
            TextInput::make('sort')->label('Urutan')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()
                    ->formatStateUsing(fn ($state, MenuCategory $record) => ($record->icon ?: MenuIcon::forCategory($state)).'  '.$state),
                TextColumn::make('menus_count')->label('Jumlah menu')->counts('menus'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMenuCategories::route('/')];
    }
}
