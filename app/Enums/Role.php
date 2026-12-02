<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Kasir = 'kasir';
    case Dapur = 'dapur';
    case Gudang = 'gudang';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Manager => 'Manajer',
            self::Kasir => 'Kasir',
            self::Dapur => 'Koki / dapur',
            self::Gudang => 'Gudang / pembelian',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
