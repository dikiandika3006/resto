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
use App\Services\PricingService;
use App\Services\SaleService;
use App\Services\ShiftService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use UnitEnum;

class Kasir extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Kasir (POS)';

    protected static ?string $title = 'Kasir';

    protected static ?string $slug = 'kasir';

    protected string $view = 'filament.pages.kasir';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?int $channelId = null;

    public ?int $categoryId = null;

    public string $search = '';

    public string $tableNo = '';

    public string $customerName = '';

    /** @var list<array{key: string, menu_id: int, name: string, qty: int, modifier_ids: list<int>, notes: string}> */
    public array $cart = [];

    public float|int|string|null $orderDiscount = 0;

    public ?int $paymentMethodId = null;

    public float|int|string|null $paymentAmount = null;

    public string $paymentReference = '';

    public ?int $lastSaleId = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Kasir, Role::Manager);
    }

    public function mount(): void
    {
        $this->channelId = Channel::query()->where('is_active', true)->where('code', 'dine_in')->value('id')
            ?? Channel::query()->where('is_active', true)->orderBy('id')->value('id');
        $this->paymentMethodId = PaymentMethod::query()->where('is_active', true)->orderBy('sort')->value('id');
    }

    #[Computed]
    public function shift(): ?CashShift
    {
        return CashShift::openFor(auth()->user());
    }

    #[Computed]
    public function channels()
    {
        return Channel::query()->where('is_active', true)->orderBy('id')->get();
    }

    #[Computed]
    public function categories()
    {
        return MenuCategory::query()->orderBy('sort')->orderBy('name')->get();
    }

    #[Computed]
    public function paymentMethods()
    {
        return PaymentMethod::query()->where('is_active', true)->orderBy('sort')->get();
    }

    #[Computed]
    public function menus()
    {
        return Menu::query()
            ->where('is_active', true)
            ->with(['prices', 'modifiers' => fn ($q) => $q->where('is_active', true)])
            ->when($this->categoryId, fn ($q) => $q->where('menu_category_id', $this->categoryId))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('code', 'like', '%'.$this->search.'%')))
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'image' => $m->image,
                'price' => $m->priceFor($this->channelId),
                'has_modifiers' => $m->modifiers->isNotEmpty(),
            ]);
    }

    /** Baris keranjang lengkap dengan harga kanal aktif. */
    #[Computed]
    public function lines(): array
    {
        if ($this->cart === []) {
            return [];
        }

        $menus = Menu::query()->with(['prices', 'modifiers'])->whereIn('id', array_column($this->cart, 'menu_id'))->get()->keyBy('id');

        return collect($this->cart)->map(function (array $row) use ($menus) {
            $menu = $menus->get($row['menu_id']);
            $mods = $menu?->modifiers->whereIn('id', $row['modifier_ids']) ?? collect();
            $price = $menu?->priceFor($this->channelId);
            $unit = $price === null ? null : $price + (float) $mods->sum('price');

            return [
                ...$row,
                'price' => $price,
                'unit' => $unit,
                'total' => $unit === null ? null : $unit * $row['qty'],
                'available_modifiers' => $menu?->modifiers->where('is_active', true)->values() ?? collect(),
                'modifier_names' => $mods->pluck('name')->all(),
            ];
        })->all();
    }

    #[Computed]
    public function totals(): array
    {
        $subtotal = (float) collect($this->lines)->sum(fn ($l) => $l['total'] ?? 0);

        return app(PricingService::class)->totals(
            $subtotal,
            (float) ($this->orderDiscount ?: 0),
            Setting::current(),
            Channel::find($this->channelId),
        );
    }

    #[Computed]
    public function change(): float
    {
        return max(0, (float) ($this->paymentAmount ?: 0) - $this->totals['total']);
    }

    public function addMenu(int $menuId): void
    {
        $menu = Menu::find($menuId);
        if (! $menu) {
            return;
        }

        if ($menu->priceFor($this->channelId) === null) {
            Notification::make()->title("{$menu->name} belum punya harga di kanal ini")->warning()->send();

            return;
        }

        // Tambah qty kalau menu yang sama tanpa modifier/catatan sudah ada di keranjang
        foreach ($this->cart as $i => $row) {
            if ($row['menu_id'] === $menuId && $row['modifier_ids'] === [] && $row['notes'] === '') {
                $this->cart[$i]['qty']++;
                $this->syncPayment();

                return;
            }
        }

        $this->cart[] = [
            'key' => (string) Str::uuid(),
            'menu_id' => $menuId,
            'name' => $menu->name,
            'qty' => 1,
            'modifier_ids' => [],
            'notes' => '',
        ];
        $this->syncPayment();
    }

    public function increment(string $key): void
    {
        $this->updateLine($key, fn ($row) => [...$row, 'qty' => $row['qty'] + 1]);
    }

    public function decrement(string $key): void
    {
        $this->updateLine($key, fn ($row) => $row['qty'] > 1 ? [...$row, 'qty' => $row['qty'] - 1] : null);
    }

    public function removeLine(string $key): void
    {
        $this->updateLine($key, fn () => null);
    }

    public function toggleModifier(string $key, int $modifierId): void
    {
        $this->updateLine($key, function ($row) use ($modifierId) {
            $ids = collect($row['modifier_ids']);
            $ids = $ids->contains($modifierId) ? $ids->reject(fn ($id) => $id === $modifierId) : $ids->push($modifierId);

            return [...$row, 'modifier_ids' => $ids->values()->all()];
        });
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->orderDiscount = 0;
        $this->tableNo = '';
        $this->customerName = '';
        $this->paymentAmount = null;
        $this->paymentReference = '';
    }

    public function updatedChannelId(): void
    {
        $this->syncPayment();
    }

    public function updatedOrderDiscount(): void
    {
        $this->syncPayment();
    }

    public function selectPaymentMethod(int $id): void
    {
        $this->paymentMethodId = $id;
        $this->syncPayment();
    }

    public function setAmount(float|int $amount): void
    {
        $this->paymentAmount = $amount;
    }

    /** Pembayaran non-tunai selalu pas; tunai dikosongkan supaya kasir mengisi uang diterima. */
    private function syncPayment(): void
    {
        unset($this->lines, $this->totals);
        $method = PaymentMethod::find($this->paymentMethodId);
        if ($method && ! $method->is_cash) {
            $this->paymentAmount = $this->totals['total'];
        }
    }

    private function updateLine(string $key, callable $fn): void
    {
        $cart = [];
        foreach ($this->cart as $row) {
            if ($row['key'] === $key) {
                $row = $fn($row);
            }
            if ($row !== null) {
                $cart[] = $row;
            }
        }
        $this->cart = $cart;
        $this->syncPayment();
    }

    public function pay(): void
    {
        $shift = $this->shift;
        if (! $shift) {
            Notification::make()->title('Buka shift dulu sebelum transaksi')->warning()->send();

            return;
        }

        try {
            $sale = app(SaleService::class)->checkout(
                cart: collect($this->cart)->map(fn ($r) => [
                    'menu_id' => $r['menu_id'], 'qty' => $r['qty'], 'modifier_ids' => $r['modifier_ids'], 'notes' => $r['notes'] ?: null,
                ])->all(),
                channel: Channel::findOrFail($this->channelId),
                payments: [[
                    'payment_method_id' => $this->paymentMethodId,
                    'amount' => (float) ($this->paymentAmount ?: 0),
                    'reference' => $this->paymentReference ?: null,
                ]],
                cashier: auth()->user(),
                shift: $shift,
                meta: [
                    'table_no' => $this->tableNo ?: null,
                    'customer_name' => $this->customerName ?: null,
                    'discount' => (float) ($this->orderDiscount ?: 0),
                ],
            );
        } catch (ValidationException $e) {
            Notification::make()->title('Transaksi gagal')->body(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        } catch (InsufficientStockException $e) {
            Notification::make()->title('Stok bahan tidak cukup')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        $this->lastSaleId = $sale->id;
        $change = (float) $sale->change;
        $this->clearCart();

        Notification::make()
            ->title("Transaksi {$sale->number} berhasil")
            ->body($change > 0 ? 'Kembalian Rp '.number_format($change, 0, ',', '.') : null)
            ->success()
            ->send();

        $this->dispatch('open-receipt', url: route('sales.receipt', ['sale' => $sale, 'print' => 1]));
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
