<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'subcategory')) {
                $table->string('subcategory', 100)->nullable()->after('category_id');
            }
            if (! Schema::hasColumn('products', 'promo_price')) {
                $table->decimal('promo_price', 12, 0)->unsigned()->nullable()->after('sale_price');
            }
            if (! Schema::hasColumn('products', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('supplier_id')->constrained('stores')->nullOnDelete();
            }
            if (! Schema::hasColumn('products', 'purchase_date')) {
                $table->date('purchase_date')->nullable()->after('warranty_months');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'store_id')) {
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign(['store_id']);
                }
                $table->dropColumn('store_id');
            }
            foreach (['subcategory', 'promo_price', 'purchase_date'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
