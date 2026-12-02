<?php

namespace App\Services;

use App\Models\CashShift;
use App\Models\Setting;
use App\Models\User;

class ShiftService
{
    public function open(User $cashier, float $openingCash): CashShift
    {
        if (CashShift::openFor($cashier)) {
            throw new \RuntimeException('Masih ada shift yang terbuka. Tutup dulu sebelum buka shift baru.');
        }

        return CashShift::create([
            'outlet_id' => Setting::current()->outlet_id,
            'cashier_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => $openingCash,
        ]);
    }

    public function close(CashShift $shift, float $actualCash, ?string $notes = null): CashShift
    {
        if (! $shift->isOpen()) {
            throw new \RuntimeException('Shift ini sudah ditutup.');
        }

        $expected = $shift->computeExpectedCash();

        $shift->update([
            'closed_at' => now(),
            'expected_cash' => $expected,
            'actual_cash' => $actualCash,
            'difference' => $actualCash - $expected,
            'notes' => $notes,
        ]);

        return $shift;
    }
}
