<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Setting;

class ReceiptController extends Controller
{
    public function __invoke(Sale $sale)
    {
        $sale->load(['items.modifiers', 'payments.method', 'channel', 'cashier', 'outlet']);

        return view('sales.receipt', [
            'sale' => $sale,
            'setting' => Setting::current(),
            'autoPrint' => request()->boolean('print'),
        ]);
    }
}
