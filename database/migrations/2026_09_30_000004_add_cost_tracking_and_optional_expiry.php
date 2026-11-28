<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_details', function (Blueprint $table) {
            $table->decimal('cost_price', 10, 2)->nullable()->after('price');
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->decimal('unit_cost', 10, 2)->nullable()->after('quantity_change');
            $table->decimal('total_cost', 12, 2)->nullable()->after('unit_cost');
            $table->string('reference')->nullable()->after('reason');
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $table->date('expiry_date')->nullable()->change();
        });

        DB::statement(<<<'SQL'
            UPDATE sale_details
            SET cost_price = (
                SELECT products.purchase_price
                FROM products
                WHERE products.id = sale_details.product_id
            )
            WHERE cost_price IS NULL
        SQL);

        DB::statement(<<<'SQL'
            UPDATE inventory_movements
            SET unit_cost = (
                    SELECT products.purchase_price
                    FROM products
                    WHERE products.id = inventory_movements.product_id
                ),
                total_cost = quantity_change * (
                    SELECT products.purchase_price
                    FROM products
                    WHERE products.id = inventory_movements.product_id
                )
            WHERE type = 'purchase_entry' AND unit_cost IS NULL
        SQL);
    }

    public function down(): void
    {
        DB::table('product_batches')->whereNull('expiry_date')->update(['expiry_date' => '2099-12-31']);

        Schema::table('product_batches', function (Blueprint $table) {
            $table->date('expiry_date')->nullable(false)->change();
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn(['unit_cost', 'total_cost', 'reference']);
        });

        Schema::table('sale_details', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
    }
};
