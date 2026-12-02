<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashShift extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'actual_cash' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public static function openFor(User $user): ?self
    {
        return static::query()->where('cashier_id', $user->id)->whereNull('closed_at')->latest('opened_at')->first();
    }

    /** Uang tunai yang seharusnya ada di laci: modal awal + pembayaran tunai bersih (setelah kembalian). */
    public function computeExpectedCash(): float
    {
        $cashIn = (float) SalePayment::query()
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->join('payment_methods', 'payment_methods.id', '=', 'sale_payments.payment_method_id')
            ->where('sales.cash_shift_id', $this->id)
            ->where('sales.status', 'paid')
            ->where('payment_methods.is_cash', true)
            ->sum('sale_payments.amount');

        $change = (float) $this->sales()->where('status', 'paid')->sum('change');

        return (float) $this->opening_cash + $cashIn - $change;
    }
}
