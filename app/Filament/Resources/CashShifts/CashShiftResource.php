<?php

namespace App\Filament\Resources\CashShifts;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\CashShifts\Pages\ListCashShifts;
use App\Models\CashShift;
use App\Models\User;
use App\Support\Fmt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CashShiftResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = CashShift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Banknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'shift kasir';

    protected static ?string $pluralModelLabel = 'Shift kasir';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Kasir];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();
        if ($user instanceof User && $user->role === Role::Kasir) {
            $query->where('cashier_id', $user->id);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('cashier')
                ->withCount(['sales as sales_count' => fn ($q) => $q->where('status', 'paid')])
                ->withSum(['sales as sales_total' => fn ($q) => $q->where('status', 'paid')], 'total'))
            ->defaultSort('opened_at', 'desc')
            ->columns([
                TextColumn::make('cashier.name')->label('Kasir'),
                TextColumn::make('opened_at')->label('Buka')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('closed_at')->label('Tutup')->dateTime('d M Y H:i')->placeholder('Masih buka'),
                TextColumn::make('sales_count')->label('Transaksi'),
                TextColumn::make('sales_total')->label('Omzet')->formatStateUsing(fn ($state) => Fmt::rp($state))->default(0),
                TextColumn::make('opening_cash')->label('Modal awal')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('expected_cash')->label('Kas seharusnya')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('actual_cash')->label('Kas dihitung')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('difference')->label('Selisih')->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->color(fn ($state) => $state === null ? null : ((float) $state < 0 ? 'danger' : ((float) $state > 0 ? 'warning' : 'success'))),
                TextColumn::make('notes')->label('Catatan')->toggleable(isToggledHiddenByDefault: true),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCashShifts::route('/')];
    }
}
