<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    public const TYPES = [
        'saldo_awal' => 'Saldo awal',
        'penerimaan' => 'Penerimaan',
        'produksi_keluar' => 'Produksi (bahan keluar)',
        'produksi_masuk' => 'Produksi (hasil masuk)',
        'penjualan' => 'Penjualan',
        'batal_penjualan' => 'Batal penjualan',
        'waste' => 'Waste',
        'mutasi_keluar' => 'Mutasi keluar',
        'mutasi_masuk' => 'Mutasi masuk',
        'opname' => 'Opname',
        'penyesuaian' => 'Penyesuaian',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'datetime', 'qty' => 'decimal:4', 'unit_cost' => 'decimal:4'];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(StockLot::class, 'stock_lot_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function value(): float
    {
        return (float) $this->qty * (float) $this->unit_cost;
    }
}
