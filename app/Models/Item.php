<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    public const TYPES = [
        'bahan_baku' => 'Bahan baku',
        'wip' => 'Setengah jadi (WIP)',
        'kemasan' => 'Kemasan',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'purchase_to_stock' => 'decimal:4',
            'min_stock' => 'decimal:4',
            'variance_tolerance_percent' => 'decimal:2',
            'last_cost' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function stockUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'stock_unit_id');
    }

    public function purchaseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'purchase_unit_id');
    }

    public function defaultWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'default_warehouse_id');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(StockLot::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Resep untuk membuat item WIP ini. */
    public function recipe(): HasOne
    {
        return $this->hasOne(Recipe::class, 'output_item_id')->where('is_active', true)->latest('version');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function stockQty(?int $warehouseId = null): float
    {
        return (float) $this->lots()
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->sum('qty');
    }

    public function varianceTolerance(): float
    {
        return (float) ($this->variance_tolerance_percent ?? $this->category?->variance_tolerance_percent ?? 0);
    }

    public function label(): string
    {
        return "{$this->code} · {$this->name}";
    }
}
