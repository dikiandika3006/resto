<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:4', 'item_yield_percent' => 'decimal:2'];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Qty stok yang terpotong = takaran bersih ÷ yield bahan. */
    public function grossQty(): float
    {
        $yield = (float) $this->item_yield_percent ?: 100;

        return (float) $this->qty / ($yield / 100);
    }
}
