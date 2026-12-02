<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warehouse extends Model
{
    public const TYPES = [
        'kering' => 'Gudang kering',
        'chiller' => 'Chiller',
        'freezer' => 'Freezer',
        'dapur' => 'Dapur',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'temperature_c' => 'decimal:1'];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
