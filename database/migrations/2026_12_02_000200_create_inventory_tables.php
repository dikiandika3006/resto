<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_lots', function (Blueprint $table) {
            $table->id();
            $table->string('lot_number', 40)->unique();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->decimal('initial_qty', 15, 4);
            $table->decimal('qty', 15, 4); // sisa
            $table->decimal('unit_cost', 15, 4);
            $table->date('lot_date');
            $table->date('expiry_date')->nullable();
            $table->nullableMorphs('source');
            $table->timestamps();
            $table->index(['item_id', 'warehouse_id', 'lot_date']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->dateTime('date');
            $table->foreignId('stock_lot_id')->constrained();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('type', 20); // saldo_awal, penerimaan, produksi_keluar, produksi_masuk, penjualan, waste, mutasi_keluar, mutasi_masuk, opname, penyesuaian
            $table->decimal('qty', 15, 4); // + masuk, - keluar
            $table->decimal('unit_cost', 15, 4);
            $table->nullableMorphs('reference');
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
            $table->index(['item_id', 'date']);
        });

        Schema::create('stock_openings', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->date('date');
            $table->foreignId('warehouse_id')->constrained();
            $table->string('status', 10)->default('draft'); // draft, posted
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('stock_opening_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opening_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->decimal('qty', 15, 4);
            $table->decimal('unit_cost', 15, 4);
            $table->date('expiry_date')->nullable();
            $table->foreignId('stock_lot_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opening_items');
        Schema::dropIfExists('stock_openings');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_lots');
    }
};
