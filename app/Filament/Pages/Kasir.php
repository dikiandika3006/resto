<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Exceptions\InsufficientStockException;
use App\Models\CashShift;
use App\Models\Channel;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\User;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Support\MenuIcon;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use UnitEnum;

class Kasir extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Kasir (POS)';

    protected static ?string $title = 'Kasir';

    protected static ?string $slug = 'kasir';

    protected string $view = 'filament.pages.kasir';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?int $lastSaleId = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Kasir, Role::Manager);
    }

    #[Computed]
    public function shift(): ?CashShift
    {
        return CashShift::openFor(auth()->user());
    }

    /**
     * Semua data yang dibutuhkan layar kasir, dikirim sekali saat halaman dibuka.
     * Keranjang dan total dihitung di browser supaya klik terasa instan; server menghitung ulang saat bayar.
     */
    public function posData(): array
    {
        $setting = Setting::current();
        $channels = Channel::query()->where('is_active', true)->orderBy('id')->get();

        $menus = Menu::query()
            ->where('is_active', true)
            ->with(['category', 'prices', 'modifiers' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'code' => $m->code,
                'category_id' => $m->menu_category_id,
                'image' => $m->image ? Storage::url($m->image) : null,
                'icon' => $m->icon ?: MenuIcon::forMenu($m->name, $m->category?->name),
                'prices' => $m->prices->mapWithKeys(fn ($p) => [$p->channel_id => (float) $p->price]),
                'modifiers' => $m->modifiers->map(fn ($mod) => ['id' => $mod->id, 'name' => $mod->name, 'price' => (float) $mod->price])->values(),
            ])
            ->values();

        return [
            'channels' => $channels->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'commission' => (float) $c->commission_percent])->values(),
            'defaultChannelId' => $channels->firstWhere('code', 'dine_in')?->id ?? $channels->first()?->id,
            'categories' => MenuCategory::query()->orderBy('sort')->orderBy('name')->get(['id', 'name', 'icon'])
                ->map(fn (MenuCategory $c) => ['id' => $c->id, 'name' => $c->name, 'icon' => $c->icon ?: MenuIcon::forCategory($c->name)])
                ->values(),
            'menus' => $menus,
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort')->get(['id', 'name', 'is_cash']),
            'setting' => [
                'tax' => (float) $setting->tax_percent,
                'service' => (float) $setting->service_percent,
                'taxOnService' => (bool) $setting->tax_on_service,
                'rounding' => (int) $setting->rounding,
            ],
        ];
    }

    /**
     * Dipanggil dari browser saat tombol Bayar ditekan.
     *
     * @param  array<string, mixed>  $order
     * @return array{ok: bool, message: string, receipt_url?: string, change?: float}
     */
    public function pay(array $order): array
    {
        $shift = $this->shift;
        if (! $shift) {
            return ['ok' => false, 'message' => 'Buka shift dulu sebelum transaksi.'];
        }

        try {
            $sale = app(SaleService::class)->checkout(
                cart: collect($order['cart'] ?? [])->map(fn ($r) => [
                    'menu_id' => (int) $r['menu_id'],
                    'qty' => (float) $r['qty'],
                    'modifier_ids' => array_map('intval', $r['modifier_ids'] ?? []),
                    'notes' => ($r['notes'] ?? '') ?: null,
                ])->all(),
                channel: Channel::findOrFail((int) $order['channel_id']),
                payments: [[
                    'payment_method_id' => (int) $order['payment_method_id'],
                    'amount' => (float) ($order['amount'] ?? 0),
                    'reference' => ($order['reference'] ?? '') ?: null,
                ]],
                cashier: auth()->user(),
                shift: $shift,
                meta: [
                    'table_no' => ($order['table_no'] ?? '') ?: null,
                    'customer_name' => ($order['customer_name'] ?? '') ?: null,
                    'discount' => (float) ($order['discount'] ?? 0),
                ],
            );
        } catch (ValidationException $e) {
            return ['ok' => false, 'message' => (string) collect($e->errors())->flatten()->first()];
        } catch (InsufficientStockException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $this->lastSaleId = $sale->id;

        return [
            'ok' => true,
            'message' => "Transaksi {$sale->number} berhasil",
            'change' => (float) $sale->change,
            'receipt_url' => route('sales.receipt', ['sale' => $sale, 'print' => 1]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lastReceipt')
                ->label('Cetak struk terakhir')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->visible(fn () => $this->lastSaleId !== null)
                ->url(fn () => route('sales.receipt', $this->lastSaleId), shouldOpenInNewTab: true),
            Action::make('openShift')
                ->label('Buka shift')
                ->icon(Heroicon::OutlinedLockOpen)
                ->visible(fn () => $this->shift === null)
                ->schema([
                    TextInput::make('opening_cash')->label('Modal awal di laci')->numeric()->prefix('Rp')->default(0)->required(),
                ])
                ->action(function (array $data) {
                    app(ShiftService::class)->open(auth()->user(), (float) $data['opening_cash']);
                    unset($this->shift);
                    Notification::make()->title('Shift dibuka')->success()->send();
                }),
            Action::make('closeShift')
                ->label('Tutup shift')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn () => $this->shift !== null)
                ->modalDescription(fn () => 'Uang tunai yang seharusnya ada di laci: Rp '
                    .number_format($this->shift?->computeExpectedCash() ?? 0, 0, ',', '.')
                    .'. Hitung uang di laci lalu isi di bawah.')
                ->schema([
                    TextInput::make('actual_cash')->label('Uang tunai di laci (hasil hitung)')->numeric()->prefix('Rp')->required(),
                    Textarea::make('notes')->label('Catatan'),
                ])
                ->action(function (array $data) {
                    $shift = app(ShiftService::class)->close($this->shift, (float) $data['actual_cash'], $data['notes'] ?? null);
                    unset($this->shift);
                    $diff = (float) $shift->difference;
                    Notification::make()
                        ->title('Shift ditutup')
                        ->body($diff == 0.0 ? 'Kas pas, tidak ada selisih.' : 'Selisih kas: Rp '.number_format($diff, 0, ',', '.'))
                        ->color($diff == 0.0 ? 'success' : 'warning')
                        ->success()
                        ->send();
                }),
        ];
    }
}
