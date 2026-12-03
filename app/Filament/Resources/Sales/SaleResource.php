<?php

namespace App\Filament\Resources\Sales;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Filament\Resources\Sales\Pages\ViewSale;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use App\Support\Fmt;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SaleResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = Sale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'penjualan';

    protected static ?string $pluralModelLabel = 'Daftar penjualan';

    protected static ?string $recordTitleAttribute = 'number';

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

    public static function canVoid(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Manager);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Kasir hanya melihat transaksinya sendiri
        if ($user instanceof User && $user->role === Role::Kasir) {
            $query->where('cashier_id', $user->id);
        }

        return $query;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('number')->label('Nomor'),
                TextEntry::make('datetime')->label('Waktu')->dateTime('d M Y H:i'),
                TextEntry::make('channel.name')->label('Kanal'),
                TextEntry::make('cashier.name')->label('Kasir'),
                TextEntry::make('table_no')->label('Meja')->placeholder('-'),
                TextEntry::make('customer_name')->label('Pelanggan')->placeholder('-'),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'void' ? 'Dibatalkan' : 'Lunas')
                    ->color(fn ($state) => $state === 'void' ? 'danger' : 'success'),
                TextEntry::make('void_reason')->label('Alasan batal')->visible(fn (Sale $r) => $r->isVoid()),
            ]),
            Section::make('Item')->columnSpanFull()->schema([
                RepeatableEntry::make('items')->hiddenLabel()
                    ->table([
                        TableColumn::make('Menu'),
                        TableColumn::make('Qty'),
                        TableColumn::make('Harga'),
                        TableColumn::make('Jumlah'),
                        TableColumn::make('HPP/porsi'),
                    ])
                    ->schema([
                        TextEntry::make('menu_name')
                            ->formatStateUsing(fn ($state, $record) => $state.($record->modifiers->isNotEmpty() ? ' (+ '.$record->modifiers->pluck('name')->join(', ').')' : '')),
                        TextEntry::make('qty')->formatStateUsing(fn ($state) => Fmt::qty($state)),
                        TextEntry::make('price')->formatStateUsing(fn ($state, $record) => Fmt::rp((float) $state + (float) $record->modifiers_price)),
                        TextEntry::make('line_total')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                        TextEntry::make('hpp_snapshot')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                    ]),
            ]),
            Section::make('Ringkasan')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('discount')->label('Diskon')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('service')->label('Service')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('tax')->label('PB1')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('total')->label('Total')->weight('bold')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('paid')->label('Dibayar')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('change')->label('Kembalian')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('payments')->label('Metode bayar')
                    ->state(fn (Sale $r) => $r->payments->map(fn ($p) => $p->method->name)->join(', ')),
                TextEntry::make('hpp_total')->label('Total HPP')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('gross_margin')->label('Laba kotor')
                    ->state(fn (Sale $r) => (float) $r->subtotal - (float) $r->discount - (float) $r->hpp_total)
                    ->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('commission')->label('Komisi kanal')->formatStateUsing(fn ($state) => Fmt::rp($state)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['channel', 'cashier', 'payments.method']))
            ->defaultSort('datetime', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('datetime')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('channel.name')->label('Kanal'),
                TextColumn::make('table_no')->label('Meja')->placeholder('-')->toggleable(),
                TextColumn::make('cashier.name')->label('Kasir')->toggleable(),
                TextColumn::make('payment_methods')->label('Bayar')
                    ->state(fn (Sale $r) => $r->payments->map(fn ($p) => $p->method->name)->join(', ')),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->summarize(Sum::make()->label('Total')->query(fn ($query) => $query->where('status', 'paid'))
                        ->formatStateUsing(fn ($state) => Fmt::rp($state))),
                TextColumn::make('hpp_total')->label('HPP')->formatStateUsing(fn ($state) => Fmt::rp($state))->toggleable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'void' ? 'Dibatalkan' : 'Lunas')
                    ->color(fn ($state) => $state === 'void' ? 'danger' : 'success'),
            ])
            ->filters([
                Filter::make('period')->label('Periode')
                    ->schema([
                        DatePicker::make('from')->label('Dari')->default(now()),
                        DatePicker::make('until')->label('Sampai')->default(now()),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('datetime', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('datetime', '<=', $d))),
                SelectFilter::make('channel_id')->label('Kanal')->relationship('channel', 'name'),
                SelectFilter::make('status')->label('Status')->options(['paid' => 'Lunas', 'void' => 'Dibatalkan']),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('receipt')->label('Struk')->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->url(fn (Sale $r) => route('sales.receipt', $r), shouldOpenInNewTab: true),
                static::voidAction(),
            ]);
    }

    public static function voidAction(): Action
    {
        return Action::make('void')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Sale $record) => ! $record->isVoid() && static::canVoid())
            ->requiresConfirmation()
            ->modalHeading(fn (Sale $record) => "Batalkan {$record->number}?")
            ->modalDescription('Stok bahan dikembalikan ke lot asalnya. Transaksi tetap tersimpan dengan status dibatalkan.')
            ->schema([
                TextInput::make('reason')->label('Alasan')->required(),
            ])
            ->action(function (Sale $record, array $data) {
                app(SaleService::class)->void($record, auth()->user(), $data['reason']);
                Notification::make()->title('Transaksi dibatalkan')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSales::route('/'),
            'view' => ViewSale::route('/{record}'),
        ];
    }
}
