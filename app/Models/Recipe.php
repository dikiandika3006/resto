<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    public const TYPES = [
        'menu' => 'Menu (per porsi)',
        'wip' => 'Setengah jadi (batch)',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'yield_qty' => 'decimal:4',
            'standard_yield_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RecipeLine::class)->orderBy('sort')->orderBy('id');
    }

    public function outputItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'output_item_id');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }
}
