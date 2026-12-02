<?php

namespace App\Services;

use App\Models\StockOpening;
use Illuminate\Support\Facades\DB;

class StockOpeningService
{
    public function __construct(private StockService $stock) {}

    /** Posting saldo awal: tiap baris jadi satu lot baru. Setelah diposting dokumen terkunci. */
    public function post(StockOpening $opening): void
    {
        if ($opening->isPosted()) {
            throw new \RuntimeException('Dokumen ini sudah diposting.');
        }

        $opening->loadMissing('items.item');

        if ($opening->items->isEmpty()) {
            throw new \RuntimeException('Belum ada baris bahan.');
        }

        DB::transaction(function () use ($opening) {
            foreach ($opening->items as $row) {
                $lot = $this->stock->receive(
                    item: $row->item,
                    warehouseId: $opening->warehouse_id,
                    qty: (float) $row->qty,
                    unitCost: (float) $row->unit_cost,
                    type: 'saldo_awal',
                    reference: $opening,
                    date: $opening->date,
                    expiryDate: $row->expiry_date,
                );
                $row->update(['stock_lot_id' => $lot->id]);
            }

            $opening->update([
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id(),
            ]);
        });
    }
}
