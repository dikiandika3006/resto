# Egao

ERP untuk resto / F&B UMKM dengan proses masak: resep (BOM) bertingkat, HPP per porsi pakai FIFO,
stok per lot, dan (nanti) POS, produksi batch, opname, sampai laporan keuangan.

Stack: Laravel 13, Filament 5, MySQL (laragon), PHP 8.3+.

## Status

**Fase 1 Â· Fondasi (sudah jalan)**

- Master data: outlet, gudang/lokasi, satuan & konversi, kategori bahan (dengan toleransi selisih opname),
  bahan baku / WIP / kemasan, supplier, kanal penjualan & komisi, kategori menu, alasan waste, alasan selisih stok
- Menu dengan harga per kanal (dine-in, takeaway, GoFood, dst.) dan modifier / add-on
- Resep (BOM) bertingkat: menu bisa memakai bahan WIP (bumbu dasar, sambal, nasi) yang punya resep sendiri
- HPP per porsi = Î£ (takaran Ã· yield bahan Ã— harga FIFO) Ã· jumlah porsi; food cost % dan tanda merah kalau di atas target
- Inventory dasar: stok per lot (tanggal masuk & kedaluwarsa), kartu stok, saldo awal stok (dokumen draft â†’ posting â†’ terkunci)
- Semua perubahan stok lewat `App\Services\StockService` (keluar selalu FIFO)
- Pengaturan outlet: PB1 dan service charge dalam persen (0 = tidak dipakai), pembulatan, target food cost, catatan struk
- User & peran: pemilik, manajer, kasir, dapur, gudang
- Dasbor: nilai stok, bahan di bawah minimum, lot hampir kedaluwarsa, menu di atas target food cost

**POS & kasir (sudah jalan)**

- Layar kasir terasa instan: keranjang dan total dihitung di browser, server hanya dipanggil saat bayar (dan menghitung ulang)
- Layar kasir: pilih kanal (dine-in, takeaway, ojol), cari menu per kategori, add-on per baris, meja & nama pelanggan,
  diskon, PB1 & service sesuai pengaturan, pembulatan, bayar tunai (tombol uang pas / pecahan) atau non-tunai, kembalian
- Saat bayar, stok bahan dipotong otomatis sesuai resep (FIFO), termasuk add-on. Bahan WIP yang belum dimasak batch
  dipotong dari bahan bakunya. Kalau stok bahan kurang, transaksi ditolak dan tidak ada yang tersimpan
- HPP per porsi disimpan di tiap baris penjualan (`hpp_snapshot`) supaya laporan margin lama tidak berubah
- Struk 58 mm (otomatis terbuka untuk dicetak), cetak ulang dari daftar penjualan
- Buka/tutup shift kasir: modal awal, kas seharusnya vs hasil hitung, selisih kas
- Daftar penjualan (kasir hanya melihat transaksinya sendiri), batal transaksi oleh manajer/pemilik: stok kembali ke lot asal

**Berikutnya**

| Fase | Isi |
| --- | --- |
| 2 Â· Arus barang | Pembelian (PO, terima barang, bayar supplier), produksi batch dengan yield aktual, mutasi antar gudang, stok opname mingguan/harian dengan persetujuan pemilik |
| 3 Â· Jualan (sisa) | Layar dapur (KDS), split bill, pembayaran campuran |
| 4 Â· Kontrol | Waste, usage teoritis vs aktual, menu engineering |
| 5 Â· Keuangan | Jurnal otomatis, kas & bank, hutang/piutang, laba rugi, arus kas, neraca, tutup buku bulanan |

## Instalasi di laragon

```bash
cd C:\laragon\www
git clone https://github.com/dikiandika3006/resto.git
cd resto
composer install
copy .env.example .env
php artisan key:generate
```

Buat database `resto` di MySQL laragon (HeidiSQL atau `mysql -u root -e "create database resto"`), lalu:

```bash
php artisan migrate --seed
php artisan storage:link
```

Buka http://resto.test/admin (atau `php artisan serve` lalu http://127.0.0.1:8000/admin).

Login awal: `owner@resto.test` / `password` (ganti setelah login).

Seeder mengisi data dasar (gudang, satuan, kanal, metode bayar, alasan waste/selisih) dan 17 contoh menu
(makanan, camilan, minuman) lengkap dengan resep bertingkat, add-on, harga per kanal, dan saldo awal stok,
supaya angka HPP dan kasir langsung bisa dicoba. Untuk menambah contoh menu ke database yang sudah ada:
`php artisan db:seed --class=SampleMenuSeeder` (aman diulang).
Di lingkungan `production`, contoh data tidak diisi.

## Test

```bash
php artisan test
```

## Aturan penting di kode

- Semua gerak stok wajib lewat `StockService::receive()` / `issue()`; jangan ubah `stock_lots.qty` langsung.
- Dokumen yang sudah diposting tidak diedit. Koreksi lewat dokumen balik.
- HPP dibaca dari lot FIFO (`StockService::fifoCost()`), dengan `items.last_cost` sebagai cadangan kalau stok kosong.
