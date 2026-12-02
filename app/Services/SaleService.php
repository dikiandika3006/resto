<?php

namespace App\Services;

use App\Models\CashShift;
use App\Models\Channel;
use App\Models\Menu;
use App\Models\Modifier;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private PricingService $pricing,
        private BackflushService $backflush,
        private StockService $stock,
    ) {}

    /**
     * Susun baris keranjang dengan harga sesuai kanal.
     *
     * @param  list<array{menu_id: int, qty: float|int, modifier_ids?: list<int>, notes?: ?string, discount?: float|int}>  $cart
     * @return list<array<string, mixed>>
     */
    public function priceCart(array $cart, Channel $channel): array
    {
        $menus = Menu::query()->with(['prices', 'recipe'])->whereIn('id', array_column($cart, 'menu_id'))->get()->keyBy('id');
        $modifierIds = collect($cart)->pluck('modifier_ids')->flatten()->filter()->unique()->all();
        $modifiers = Modifier::query()->whereIn('id', $modifierIds)->get()->keyBy('id');

        $lines = [];
        foreach ($cart as $row) {
            $menu = $menus->get($row['menu_id']) ?? throw ValidationException::withMessages(['cart' => 'Menu tidak ditemukan.']);
            $price = $menu->priceFor($channel->id);
            if ($price === null) {
                throw ValidationException::withMessages(['cart' => "{$menu->name} belum punya harga di kanal {$channel->name}."]);
            }

            $qty = (float) $row['qty'];
            if ($qty <= 0) {
                continue;
            }

            $mods = collect($row['modifier_ids'] ?? [])->map(fn ($id) => $modifiers->get($id))->filter()->values();
            $modsPrice = (float) $mods->sum('price');
            $gross = ($price + $modsPrice) * $qty;
            $discount = min((float) ($row['discount'] ?? 0), $gross);

            $lines[] = [
                'menu' => $menu,
                'modifiers' => $mods,
                'qty' => $qty,
                'price' => $price,
                'modifiers_price' => $modsPrice,
                'discount' => $discount,
                'line_total' => $gross - $discount,
                'notes' => $row['notes'] ?? null,
            ];
        }

        return $lines;
    }

    /**
     * Simpan transaksi, potong stok sesuai resep (FIFO), dan catat pembayaran. Semua atau tidak sama sekali.
     *
     * @param  list<array<string, mixed>>  $cart
     * @param  list<array{payment_method_id: int, amount: float|int, reference?: ?string}>  $payments
     * @param  array{table_no?: ?string, customer_name?: ?string, discount?: float|int, notes?: ?string}  $meta
     */
    public function checkout(array $cart, Channel $channel, array $payments, User $cashier, ?CashShift $shift, array $meta = []): Sale
    {
        $lines = $this->priceCart($cart, $channel);
        if ($lines === []) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        $setting = Setting::current();
        $totals = $this->pricing->totals(
            (float) array_sum(array_column($lines, 'line_total')),
            (float) ($meta['discount'] ?? 0),
            $setting,
            $channel,
        );

        $payments = array_values(array_filter($payments, fn ($p) => (float) $p['amount'] > 0));
        $paid = (float) array_sum(array_column($payments, 'amount'));
        if ($paid + 0.001 < $totals['total']) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran kurang dari total.']);
        }

        $methods = PaymentMethod::query()->whereIn('id', array_column($payments, 'payment_method_id'))->get()->keyBy('id');
        $change = $paid - $totals['total'];
        $cashPaid = (float) collect($payments)->filter(fn ($p) => $methods->get($p['payment_method_id'])?->is_cash)->sum('amount');
        if ($change > 0.001 && $cashPaid + 0.001 < $change) {
            throw ValidationException::withMessages(['payments' => 'Kembalian hanya bisa dari pembayaran tunai. Kurangi nominal non-tunai.']);
        }

        return DB::transaction(function () use ($lines, $channel, $payments, $cashier, $shift, $meta, $setting, $totals, $paid, $change) {
            $sale = Sale::create([
                'number' => Sale::nextNumber(),
                'datetime' => now(),
                'outlet_id' => $setting->outlet_id,
                'channel_id' => $channel->id,
                'cash_shift_id' => $shift?->id,
                'cashier_id' => $cashier->id,
                'table_no' => $meta['table_no'] ?? null,
                'customer_name' => $meta['customer_name'] ?? null,
                'notes' => $meta['notes'] ?? null,
                ...collect($totals)->only(['subtotal', 'discount', 'service', 'tax', 'rounding', 'total', 'commission', 'tax_percent', 'service_percent'])->all(),
                'paid' => $paid,
                'change' => $change,
                'status' => 'paid',
            ]);

            $hppTotal = 0.0;
            foreach ($lines as $line) {
                $item = $sale->items()->create([
                    'menu_id' => $line['menu']->id,
                    'menu_name' => $line['menu']->name,
                    'qty' => $line['qty'],
                    'price' => $line['price'],
                    'modifiers_price' => $line['modifiers_price'],
                    'discount' => $line['discount'],
                    'line_total' => $line['line_total'],
                    'notes' => $line['notes'],
                ]);

                $cost = 0.0;
                if ($line['menu']->recipe) {
                    $cost += $this->backflush->consumeRecipe($line['menu']->recipe, $line['qty'], 'penjualan', $sale);
                }
                foreach ($line['modifiers'] as $mod) {
                    $item->modifiers()->create(['modifier_id' => $mod->id, 'name' => $mod->name, 'price' => $mod->price]);
                    if ($mod->recipe) {
                        $cost += $this->backflush->consumeRecipe($mod->recipe, $line['qty'], 'penjualan', $sale);
                    }
                }

                $item->update(['hpp_snapshot' => $cost / $line['qty']]);
                $hppTotal += $cost;
            }

            foreach ($payments as $p) {
                $sale->payments()->create([
                    'payment_method_id' => $p['payment_method_id'],
                    'amount' => $p['amount'],
                    'reference' => $p['reference'] ?? null,
                ]);
            }

            $sale->update(['hpp_total' => $hppTotal]);

            return $sale->fresh(['items.modifiers', 'payments.method', 'channel', 'cashier']);
        });
    }

    /** Batalkan transaksi: stok kembali ke lot asalnya, transaksi ditandai void (tidak dihapus). */
    public function void(Sale $sale, User $by, string $reason): void
    {
        if ($sale->isVoid()) {
            throw new \RuntimeException('Transaksi ini sudah dibatalkan.');
        }

        DB::transaction(function () use ($sale, $by, $reason) {
            $movements = StockMovement::query()
                ->where('reference_type', $sale->getMorphClass())
                ->where('reference_id', $sale->id)
                ->where('type', 'penjualan')
                ->get();

            $this->stock->reverse($movements, 'batal_penjualan', $sale, "Batal {$sale->number}");

            $sale->update([
                'status' => 'void',
                'voided_at' => now(),
                'voided_by' => $by->id,
                'void_reason' => $reason,
            ]);
        });
    }
}
