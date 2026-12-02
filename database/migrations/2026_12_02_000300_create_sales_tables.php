<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->boolean('is_cash')->default(false); // masuk laci kasir
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('cashier_id')->constrained('users');
            $table->dateTime('opened_at');
            $table->decimal('opening_cash', 15, 2)->default(0);
            $table->dateTime('closed_at')->nullable();
            $table->decimal('expected_cash', 15, 2)->nullable();
            $table->decimal('actual_cash', 15, 2)->nullable();
            $table->decimal('difference', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->dateTime('datetime');
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('channel_id')->constrained();
            $table->foreignId('cash_shift_id')->nullable()->constrained();
            $table->foreignId('cashier_id')->constrained('users');
            $table->string('table_no', 20)->nullable();
            $table->string('customer_name')->nullable();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('service', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('rounding', 15, 2)->default(0);
            $table->decimal('total', 15, 2);
            $table->decimal('paid', 15, 2)->default(0);
            $table->decimal('change', 15, 2)->default(0);
            $table->decimal('commission', 15, 2)->default(0); // komisi kanal ojol
            $table->decimal('hpp_total', 15, 2)->default(0);
            // snapshot setting saat transaksi
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('service_percent', 5, 2)->default(0);
            $table->string('status', 10)->default('paid'); // paid, void
            $table->text('notes')->nullable();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->index('datetime');
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained();
            $table->string('menu_name'); // snapshot
            $table->decimal('qty', 10, 2);
            $table->decimal('price', 15, 2);           // harga menu per porsi
            $table->decimal('modifiers_price', 15, 2)->default(0); // total modifier per porsi
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2);
            $table->decimal('hpp_snapshot', 15, 4)->default(0); // HPP per porsi (FIFO aktual)
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_id')->constrained();
            $table->string('name');
            $table->decimal('price', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained();
            $table->decimal('amount', 15, 2);
            $table->string('reference')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sale_payments', 'sale_item_modifiers', 'sale_items', 'sales', 'cash_shifts', 'payment_methods'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
