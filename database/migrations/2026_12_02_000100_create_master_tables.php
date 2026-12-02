<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->unique()->constrained();
            $table->decimal('tax_percent', 5, 2)->default(0);       // PB1, 0 = tidak dipakai
            $table->decimal('service_percent', 5, 2)->default(0);   // 0 = tidak dipakai
            $table->boolean('tax_on_service')->default(true);       // PB1 dihitung dari (subtotal + service)
            $table->unsignedInteger('rounding')->default(0);        // pembulatan total, mis. 100 / 500 / 1000; 0 = tidak
            $table->decimal('food_cost_target_percent', 5, 2)->default(35);
            $table->text('receipt_footer')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 20); // kering, chiller, freezer, dapur
            $table->decimal('temperature_c', 5, 1)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('variance_tolerance_percent', 5, 2)->default(2);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 20); // bahan_baku, wip, kemasan
            $table->foreignId('item_category_id')->nullable()->constrained();
            $table->foreignId('stock_unit_id')->constrained('units');
            $table->foreignId('purchase_unit_id')->nullable()->constrained('units');
            $table->decimal('purchase_to_stock', 15, 4)->default(1); // 1 satuan beli = x satuan stok
            $table->unsignedInteger('shelf_life_days')->nullable();
            $table->decimal('min_stock', 15, 4)->default(0);
            $table->decimal('variance_tolerance_percent', 5, 2)->nullable(); // kosong = ikut kategori
            $table->foreignId('default_warehouse_id')->nullable()->constrained('warehouses');
            $table->decimal('last_cost', 15, 4)->default(0); // harga per satuan stok dari penerimaan terakhir
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 20)->default('distributor'); // pasar, distributor, agen
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->unsignedInteger('payment_term_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 10); // menu, wip
            $table->foreignId('output_item_id')->nullable()->constrained('items'); // untuk resep WIP
            $table->decimal('yield_qty', 15, 4)->default(1);  // hasil per 1x resep (porsi / gram)
            $table->decimal('standard_yield_percent', 5, 2)->default(100); // yield masak standar (batch)
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('recipe_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->decimal('qty', 15, 4); // dalam satuan stok bahan, takaran bersih
            $table->decimal('item_yield_percent', 5, 2)->default(100);
            $table->string('notes')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->foreignId('menu_category_id')->nullable()->constrained();
            $table->foreignId('recipe_id')->nullable()->constrained();
            $table->string('station', 20)->nullable(); // grill, goreng, minuman (untuk KDS)
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained();
            $table->decimal('price', 15, 2);
            $table->timestamps();
            $table->unique(['menu_id', 'channel_id']);
        });

        Schema::create('modifiers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 15, 2)->default(0);
            $table->foreignId('recipe_id')->nullable()->constrained(); // bahan yang ikut terpotong
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_modifier', function (Blueprint $table) {
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_id')->constrained()->cascadeOnDelete();
            $table->primary(['menu_id', 'modifier_id']);
        });

        Schema::create('waste_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('variance_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['variance_reasons', 'waste_reasons', 'menu_modifier', 'modifiers', 'menu_prices', 'menus',
            'recipe_lines', 'recipes', 'menu_categories', 'channels', 'suppliers', 'items', 'item_categories',
            'units', 'warehouses', 'settings', 'outlets'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
