<?php

namespace App\Exceptions;

use App\Models\Item;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public Item $item, public float $needed, public float $available)
    {
        parent::__construct(sprintf(
            'Stok %s tidak cukup: butuh %s, tersedia %s.',
            $item->name,
            rtrim(rtrim(number_format($needed, 4, ',', '.'), '0'), ','),
            rtrim(rtrim(number_format($available, 4, ',', '.'), '0'), ','),
        ));
    }
}
