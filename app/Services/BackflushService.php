<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Model;

/**
 * Memotong stok bahan sesuai resep saat menu terjual (backflush).
 *
 * Bahan WIP (nasi, sambal, bumbu dasar) diambil dari stok WIP hasil masak batch dulu.
 * Kalau stok WIP kurang, sisanya dipotong langsung dari bahan baku resep WIP itu,
 * supaya kasir tetap bisa jualan walau batch belum dicatat.
 */
class BackflushService
{
    /** @var array<int, true> */
    private array $visiting = [];

    public function __construct(private StockService $stock) {}

    /**
     * Pakai resep untuk menghasilkan $outputQty satuan hasil (porsi untuk menu). Mengembalikan total biaya FIFO.
     */
    public function consumeRecipe(Recipe $recipe, float $outputQty, string $type, ?Model $reference = null): float
    {
        if (isset($this->visiting[$recipe->id])) {
            throw new \RuntimeException("Resep {$recipe->name} memakai dirinya sendiri (melingkar).");
        }
        $this->visiting[$recipe->id] = true;

        try {
            $recipe->loadMissing('lines.item');
            $factor = $outputQty / ((float) $recipe->yield_qty ?: 1);
            $cost = 0.0;

            foreach ($recipe->lines as $line) {
                $cost += $this->consumeItem($line->item, $line->grossQty() * $factor, $type, $reference);
            }

            return $cost;
        } finally {
            unset($this->visiting[$recipe->id]);
        }
    }

    public function consumeItem(Item $item, float $qty, string $type, ?Model $reference = null): float
    {
        $qty = round($qty, 4);
        if ($qty <= 0) {
            return 0.0;
        }

        $available = $this->stock->availableQty($item);

        if ($available + 1e-9 >= $qty) {
            return $this->stock->issue($item, null, $qty, $type, $reference)['total_cost'];
        }

        $recipe = $item->type === 'wip' ? $item->recipe : null;
        if (! $recipe) {
            throw new InsufficientStockException($item, $qty, $available);
        }

        $cost = 0.0;
        if ($available > 0) {
            $cost += $this->stock->issue($item, null, $available, $type, $reference)['total_cost'];
        }

        return $cost + $this->consumeRecipe($recipe, $qty - $available, $type, $reference);
    }
}
