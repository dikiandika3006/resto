<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['commission_percent' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
