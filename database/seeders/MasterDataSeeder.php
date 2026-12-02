<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\ItemCategory;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\VarianceReason;
use App\Models\Warehouse;
use App\Models\WasteReason;
use Illuminate\Database\Seeder;

/** Data dasar yang dibutuhkan setiap instalasi. */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $outlet = Outlet::firstOrCreate(['code' => 'OUT01'], ['name' => 'Outlet Utama']);
        Setting::firstOrCreate(['outlet_id' => $outlet->id], [
            'tax_percent' => 0,
            'service_percent' => 0,
            'food_cost_target_percent' => 35,
            'receipt_footer' => 'Terima kasih, sampai jumpa lagi!',
        ]);

        foreach ([
            ['GDK', 'Gudang kering', 'kering', null],
            ['CHL', 'Chiller', 'chiller', 4],
            ['FRZ', 'Freezer', 'freezer', -18],
            ['DPR', 'Dapur', 'dapur', null],
        ] as [$code, $name, $type, $temp]) {
            Warehouse::firstOrCreate(['code' => $code], [
                'outlet_id' => $outlet->id, 'name' => $name, 'type' => $type, 'temperature_c' => $temp,
            ]);
        }

        foreach ([
            'g' => 'Gram', 'kg' => 'Kilogram', 'ml' => 'Mililiter', 'l' => 'Liter', 'pcs' => 'Pcs',
            'butir' => 'Butir', 'ikat' => 'Ikat', 'dus' => 'Dus', 'karung' => 'Karung', 'pak' => 'Pak',
            'jrg' => 'Jerigen', 'ekor' => 'Ekor', 'set' => 'Set', 'porsi' => 'Porsi',
        ] as $code => $name) {
            Unit::firstOrCreate(['code' => $code], ['name' => $name]);
        }

        foreach ([
            'Protein' => 1, 'Sayur & buah' => 3, 'Bumbu kering' => 2, 'Bumbu segar' => 3,
            'Minyak & lemak' => 1, 'Karbohidrat' => 2, 'Minuman' => 2, 'Kemasan' => 1, 'Setengah jadi' => 2,
        ] as $name => $tol) {
            ItemCategory::firstOrCreate(['name' => $name], ['variance_tolerance_percent' => $tol]);
        }

        foreach ([
            ['dine_in', 'Dine-in', 0],
            ['takeaway', 'Takeaway', 0],
            ['gofood', 'GoFood', 20],
            ['grabfood', 'GrabFood', 20],
            ['shopeefood', 'ShopeeFood', 20],
        ] as [$code, $name, $commission]) {
            Channel::firstOrCreate(['code' => $code], ['name' => $name, 'commission_percent' => $commission]);
        }

        foreach ([
            'BASI' => 'Basi / kedaluwarsa', 'GAGAL' => 'Gagal masak', 'JATUH' => 'Jatuh / tumpah',
            'TRIM' => 'Sisa trim', 'RETUR' => 'Retur pelanggan', 'SISA' => 'Sisa jualan akhir hari',
        ] as $code => $name) {
            WasteReason::firstOrCreate(['code' => $code], ['name' => $name]);
        }

        foreach ([
            ['tunai', 'Tunai', true],
            ['qris', 'QRIS', false],
            ['transfer', 'Transfer bank', false],
            ['debit', 'Kartu debit', false],
            ['ojol', 'Saldo ojol', false],
        ] as $i => [$code, $name, $isCash]) {
            PaymentMethod::firstOrCreate(['code' => $code], ['name' => $name, 'is_cash' => $isCash, 'sort' => $i]);
        }

        foreach ([
            'SUSUT' => 'Susut alami', 'WASTE' => 'Waste tidak tercatat', 'PORSI' => 'Porsi berlebih',
            'INPUT' => 'Salah input', 'HILANG' => 'Hilang',
        ] as $code => $name) {
            VarianceReason::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
