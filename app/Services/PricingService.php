<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Setting;

/**
 * Hitung total struk: subtotal − diskon, + service, + PB1, lalu pembulatan.
 * PB1/service 0 % berarti tidak dihitung.
 */
class PricingService
{
    /**
     * @param  float  $subtotal  jumlah baris setelah diskon per baris
     * @return array{subtotal: float, discount: float, service: float, tax: float, rounding: float, total: float, commission: float, tax_percent: float, service_percent: float}
     */
    public function totals(float $subtotal, float $discount, Setting $setting, ?Channel $channel = null): array
    {
        $discount = min(max($discount, 0), $subtotal);
        $base = $subtotal - $discount;

        $servicePct = (float) $setting->service_percent;
        $taxPct = (float) $setting->tax_percent;

        $service = round($base * $servicePct / 100);
        $taxBase = $base + ($setting->tax_on_service ? $service : 0);
        $tax = round($taxBase * $taxPct / 100);

        $gross = $base + $service + $tax;
        $total = $gross;
        $step = (int) $setting->rounding;
        if ($step > 0) {
            $total = round($gross / $step) * $step;
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'service' => $service,
            'tax' => $tax,
            'rounding' => $total - $gross,
            'total' => $total,
            'commission' => round($base * (float) ($channel?->commission_percent ?? 0) / 100),
            'tax_percent' => $taxPct,
            'service_percent' => $servicePct,
        ];
    }
}
