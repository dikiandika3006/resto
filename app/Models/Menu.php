<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    public const STATIONS = [
        'goreng' => 'Goreng',
        'grill' => 'Grill / bakar',
        'kuah' => 'Kuah / rebus',
        'minuman' => 'Minuman',
        'lainnya' => 'Lainnya',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(MenuPrice::class);
    }

    public function modifiers(): BelongsToMany
    {
        return $this->belongsToMany(Modifier::class);
    }

    /** Harga di kanal tertentu; default kanal dine-in (kanal pertama). */
    public function priceFor(?int $channelId = null): ?float
    {
        $channelId ??= Channel::query()->where('code', 'dine_in')->value('id')
            ?? Channel::query()->orderBy('id')->value('id');

        $price = $this->prices->firstWhere('channel_id', $channelId)?->price;

        return $price === null ? null : (float) $price;
    }
}
