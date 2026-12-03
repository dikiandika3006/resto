<?php

namespace App\Filament\Resources\StockOpenings;

use App\Enums\Role;
use App\Filament\Concerns\RestrictsToRoles;
use App\Filament\Resources\StockOpenings\Pages\CreateStockOpening;
use App\Filament\Resources\StockOpenings\Pages\EditStockOpening;
use App\Filament\Resources\StockOpenings\Pages\ListStockOpenings;
use App\Models\Item;
use App\Models\StockOpening;
use App\Services\StockOpeningService;
use App\Support\Fmt;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class StockOpeningResource extends Resource
{
    use RestrictsToRoles;

    protected static ?string $model = StockOpening::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'saldo awal stok';

    protected static ?string $pluralModelLabel = 'Saldo awal stok';

    protected static ?string $recordTitleAttribute = 'number';

    protected static function allowedRoles(): array
    {
        return [Role::Manager, Role::Gudang];
    }

    public static function canEdit(Model $record): bool
    {
        return static::userAllowed();
    }

    public static function canDelete(Model $record): bool
    {
        return static::userAllowed() && ! $record->isPosted();
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?StockOpening $record) => $record?->isPosted() ?? false;

        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('number')->label('Nomor')->default(fn () => StockOpening::nextNumber())
                    ->required()->unique(ignoreRecord: true)->disabled($locked),
                DatePicker::make('date')->label('Tanggal')->default(now())->required()->disabled($locked),
                Select::make('warehouse_id')->label('Gudang')->relationship('warehouse', 'name')->preload()->required()->disabled($locked),
                Textarea::make('notes')->label('Catatan')->columnSpanFull()->disabled($locked),
            ]),
            Section::make('Bahan')->columnSpanFull()
                ->description('Isi qty fisik dalam satuan stok dan harga per satuan stok. Tiap baris jadi satu lot saat diposting.')
                ->schema([
                    Repeater::make('items')->hiddenLabel()->relationship()
                        ->disabled($locked)
                        ->deletable(fn (?StockOpening $record) => ! ($record?->isPosted() ?? false))
                        ->addable(fn (?StockOpening $record) => ! ($record?->isPosted() ?? false))
                        ->table([
                            TableColumn::make('Bahan')->width('40%'),
                            TableColumn::make('Qty (satuan stok)'),
                            TableColumn::make('Harga per satuan'),
                            TableColumn::make('Kedaluwarsa'),
                        ])
                        ->schema([
                            Select::make('item_id')->hiddenLabel()->required()->searchable()
                                ->options(fn () => Item::query()->active()->with('stockUnit')->orderBy('name')->get()
                                    ->mapWithKeys(fn (Item $i) => [$i->id => "{$i->name} ({$i->stockUnit?->code})"]))
                                ->live()
                                ->afterStateUpdated(fn ($state, $set) => $set('unit_cost', (float) Item::find($state)?->last_cost)),
                            TextInput::make('qty')->hiddenLabel()->numeric()->required()->minValue(0.0001),
                            TextInput::make('unit_cost')->hiddenLabel()->numeric()->prefix('Rp')->required()->minValue(0),
                            DatePicker::make('expiry_date')->hiddenLabel(),
                        ])
                        ->addActionLabel('Tambah bahan')
                        ->defaultItems(1),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('warehouse')->withCount('items')
                ->withSum('items as total_value', DB::raw('qty * unit_cost')))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('items_count')->label('Baris'),
                TextColumn::make('total_value')->label('Nilai')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'posted' ? 'Diposting' : 'Draft')
                    ->color(fn ($state) => $state === 'posted' ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()->label(fn (StockOpening $r) => $r->isPosted() ? 'Lihat' : 'Ubah'),
                static::postAction(),
            ]);
    }

    public static function postAction(): Action
    {
        return Action::make('post')
            ->label('Posting')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (StockOpening $record) => ! $record->isPosted())
            ->requiresConfirmation()
            ->modalDescription('Setelah diposting, stok bertambah dan dokumen ini dikunci.')
            ->action(function (StockOpening $record) {
                try {
                    app(StockOpeningService::class)->post($record);
                    Notification::make()->title('Saldo awal diposting')->success()->send();
                } catch (\Throwable $e) {
                    Notification::make()->title('Gagal posting')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockOpenings::route('/'),
            'create' => CreateStockOpening::route('/create'),
            'edit' => EditStockOpening::route('/{record}/edit'),
        ];
    }
}
