<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['variance_tolerance_percent' => 'decimal:2'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
