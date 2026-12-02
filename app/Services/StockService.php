<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\StockLot;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mengubah stok. Semua gerak stok tercatat di stock_movements,
 * dan pengeluaran stok selalu FIFO (lot paling lama keluar duluan, biaya ikut harga lot itu).
 */
class StockService
{
    /**
     * Stok masuk: membentuk lot baru.
     */
    public function receive(
        Item $item,
        int $warehouseId,
        float $qty,
        float $unitCost,
        string $type,
        ?Model $reference = null,
        Carbon|string|null $date = null,
        Carbon|string|null $expiryDate = null,
        ?string $notes = null,
    ): StockLot {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Qty masuk harus lebih dari 0.');
        }

        $date = $date ? Carbon::parse($date) : now();

        if (! $expiryDate && $item->shelf_life_days) {
            $expiryDate = $date->copy()->addDays($item->shelf_life_days);
        }

        return DB::transaction(function () use ($item, $warehouseId, $qty, $unitCost, $type, $reference, $date, $expiryDate, $notes) {
            $lot = StockLot::create([
                'lot_number' => $this->nextLotNumber($date),
                'item_id' => $item->id,
                'warehouse_id' => $warehouseId,
                'initial_qty' => $qty,
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'lot_date' => $date->toDateString(),
                'expiry_date' => $expiryDate ? Carbon::parse($expiryDate)->toDateString() : null,
                'source_type' => $reference?->getMorphClass(),
                'source_id' => $reference?->getKey(),
            ]);

            $this->record($lot, $qty, $type, $reference, $date, $notes);

            if (in_array($type, ['penerimaan', 'saldo_awal'], true)) {
                $item->forceFill(['last_cost' => $unitCost])->save();
            }

            return $lot;
        });
    }

    /**
     * Stok keluar secara FIFO. $warehouseId null = ambil dari semua gudang (lot tertua dulu). Mengembalikan daftar potongan per lot beserta total biayanya.
     *
     * @return array{total_cost: float, lines: list<array{lot: StockLot, qty: float, unit_cost: float}>}
     */
    public function issue(
        Item $item,
        ?int $warehouseId,
        float $qty,
        string $type,
        ?Model $reference = null,
        Carbon|string|null $date = null,
        ?string $notes = null,
    ): array {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Qty keluar harus lebih dari 0.');
        }

        $date = $date ? Carbon::parse($date) : now();

        return DB::transaction(function () use ($item, $warehouseId, $qty, $type, $reference, $date, $notes) {
            $lots = StockLot::query()
                ->where('item_id', $item->id)
                ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
                ->where('qty', '>', 0)
                ->orderBy('lot_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (float) $lots->sum('qty');
            if ($available + 1e-9 < $qty) {
                throw new InsufficientStockException($item, $qty, $available);
            }

            $remaining = $qty;
            $lines = [];
            $total = 0.0;

            foreach ($lots as $lot) {
                if ($remaining <= 1e-9) {
                    break;
                }

                $take = min((float) $lot->qty, $remaining);
                $lot->qty = (float) $lot->qty - $take;
                $lot->save();

                $this->record($lot, -$take, $type, $reference, $date, $notes);

                $lines[] = ['lot' => $lot, 'qty' => $take, 'unit_cost' => (float) $lot->unit_cost];
                $total += $take * (float) $lot->unit_cost;
                $remaining -= $take;
            }

            return ['total_cost' => round($total, 4), 'lines' => $lines];
        });
    }

    /**
     * Simulasi biaya FIFO tanpa mengubah stok. Kalau stok kurang, sisanya dinilai dengan $fallbackCost.
     */
    public function fifoCost(Item $item, float $qty, ?int $warehouseId = null, ?float $fallbackCost = null): float
    {
        if ($qty <= 0) {
            return 0.0;
        }

        $lots = StockLot::query()
            ->where('item_id', $item->id)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->where('qty', '>', 0)
            ->orderBy('lot_date')
            ->orderBy('id')
            ->get(['qty', 'unit_cost']);

        $remaining = $qty;
        $total = 0.0;

        foreach ($lots as $lot) {
            $take = min((float) $lot->qty, $remaining);
            $total += $take * (float) $lot->unit_cost;
            $remaining -= $take;
            if ($remaining <= 1e-9) {
                return $total;
            }
        }

        return $total + $remaining * ($fallbackCost ?? (float) $item->last_cost);
    }

    /**
     * Kembalikan stok dari gerak keluar (misal penjualan dibatalkan) ke lot asalnya, dengan harga yang sama.
     *
     * @param  iterable<StockMovement>  $movements
     */
    public function reverse(iterable $movements, string $type, ?Model $reference = null, ?string $notes = null): void
    {
        DB::transaction(function () use ($movements, $type, $reference, $notes) {
            foreach ($movements as $movement) {
                if ((float) $movement->qty >= 0) {
                    continue;
                }
                $lot = StockLot::query()->lockForUpdate()->findOrFail($movement->stock_lot_id);
                $lot->qty = (float) $lot->qty - (float) $movement->qty;
                $lot->save();
                $this->record($lot, -(float) $movement->qty, $type, $reference ?? $movement->reference, now(), $notes);
            }
        });
    }

    public function availableQty(Item $item, ?int $warehouseId = null): float
    {
        return (float) StockLot::query()
            ->where('item_id', $item->id)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->sum('qty');
    }

    /** Nilai stok (Rp) sesuai sisa lot. */
    public function stockValue(?int $itemId = null, ?int $warehouseId = null): float
    {
        return (float) StockLot::query()
            ->when($itemId, fn ($q) => $q->where('item_id', $itemId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->where('qty', '>', 0)
            ->sum(DB::raw('qty * unit_cost'));
    }

    private function record(StockLot $lot, float $qty, string $type, ?Model $reference, Carbon $date, ?string $notes): StockMovement
    {
        return StockMovement::create([
            'date' => $date,
            'stock_lot_id' => $lot->id,
            'item_id' => $lot->item_id,
            'warehouse_id' => $lot->warehouse_id,
            'type' => $type,
            'qty' => $qty,
            'unit_cost' => $lot->unit_cost,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'notes' => $notes,
            'user_id' => auth()->id(),
        ]);
    }

    private function nextLotNumber(Carbon $date): string
    {
        $prefix = 'LOT-'.$date->format('ymd').'-';
        $last = StockLot::query()->where('lot_number', 'like', $prefix.'%')->max('lot_number');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
