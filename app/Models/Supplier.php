<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    public const TYPES = [
        'pasar' => 'Pasar',
        'distributor' => 'Distributor',
        'agen' => 'Agen',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
