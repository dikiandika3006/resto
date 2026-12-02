<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tax_percent' => 'decimal:2',
            'service_percent' => 'decimal:2',
            'tax_on_service' => 'boolean',
            'food_cost_target_percent' => 'decimal:2',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /** Setting outlet aktif (saat ini satu outlet). Dibuat otomatis kalau belum ada. */
    public static function current(): self
    {
        $outlet = Outlet::query()->orderBy('id')->first()
            ?? Outlet::create(['code' => 'OUT01', 'name' => 'Outlet Utama']);

        return static::firstOrCreate(['outlet_id' => $outlet->id]);
    }

    public function taxEnabled(): bool
    {
        return (float) $this->tax_percent > 0;
    }

    public function serviceEnabled(): bool
    {
        return (float) $this->service_percent > 0;
    }
}
