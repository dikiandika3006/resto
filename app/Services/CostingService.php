<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Menu;
use App\Models\Recipe;
use App\Models\Setting;

/**
 * Menghitung HPP dari resep (bertingkat) dengan harga bahan FIFO.
 *
 * HPP per porsi = Σ (takaran ÷ yield bahan × harga FIFO bahan) ÷ hasil resep.
 * Bahan WIP yang belum punya stok dinilai dari resepnya sendiri (dihitung naik dari bawah).
 */
class CostingService
{
    /** @var array<int, true> resep yang sedang dihitung, untuk mencegah resep saling memanggil */
    private array $visiting = [];

    public function __construct(private StockService $stock) {}

    /**
     * Rincian biaya satu resep untuk 1 satuan hasil (1 porsi untuk menu, 1 satuan stok untuk WIP).
     *
     * @return array{lines: list<array<string, mixed>>, batch_cost: float, unit_cost: float}
     */
    public function recipeBreakdown(Recipe $recipe): array
    {
        if (isset($this->visiting[$recipe->id])) {
            throw new \RuntimeException("Resep {$recipe->name} memakai dirinya sendiri (melingkar).");
        }
        $this->visiting[$recipe->id] = true;

        try {
            $recipe->loadMissing('lines.item.stockUnit');
            $lines = [];
            $batchCost = 0.0;

            foreach ($recipe->lines as $line) {
                $gross = $line->grossQty();
                $cost = $this->itemCost($line->item, $gross);
                $batchCost += $cost;

                $lines[] = [
                    'item' => $line->item,
                    'qty' => (float) $line->qty,
                    'yield_percent' => (float) $line->item_yield_percent,
                    'gross_qty' => $gross,
                    'unit' => $line->item->stockUnit?->code,
                    'unit_cost' => $gross > 0 ? $cost / $gross : 0.0,
                    'cost' => $cost,
                ];
            }

            $yieldQty = (float) $recipe->yield_qty ?: 1;

            return [
                'lines' => $lines,
                'batch_cost' => $batchCost,
                'unit_cost' => $batchCost / $yieldQty,
            ];
        } finally {
            unset($this->visiting[$recipe->id]);
        }
    }

    /** Biaya untuk memakai $qty (satuan stok) dari sebuah bahan. */
    public function itemCost(Item $item, float $qty): float
    {
        $fallback = (float) $item->last_cost;

        if ($item->type === 'wip' && $fallback <= 0 && $item->recipe) {
            $fallback = $this->recipeBreakdown($item->recipe)['unit_cost'];
        }

        return $this->stock->fifoCost($item, $qty, null, $fallback);
    }

    public function recipeUnitCost(Recipe $recipe): float
    {
        return $this->recipeBreakdown($recipe)['unit_cost'];
    }

    /**
     * @return array{hpp: float|null, price: float|null, food_cost_percent: float|null, margin: float|null, over_target: bool}
     */
    public function menuSummary(Menu $menu, ?int $channelId = null): array
    {
        $hpp = $menu->recipe ? round($this->recipeUnitCost($menu->recipe), 2) : null;
        $price = $menu->priceFor($channelId);
        $pct = ($hpp !== null && $price) ? round($hpp / $price * 100, 1) : null;
        $target = (float) Setting::current()->food_cost_target_percent;

        return [
            'hpp' => $hpp,
            'price' => $price,
            'food_cost_percent' => $pct,
            'margin' => ($hpp !== null && $price !== null) ? $price - $hpp : null,
            'over_target' => $pct !== null && $target > 0 && $pct > $target,
        ];
    }
}
