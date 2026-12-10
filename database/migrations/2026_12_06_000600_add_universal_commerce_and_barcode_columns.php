<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'business_sector')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('business_sector', 80)->nullable()->after('name');
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'barcode_type')) {
                $table->string('barcode_type', 20)->nullable()->after('barcode');
            }
            if (! Schema::hasColumn('products', 'secondary_unit')) {
                $table->string('secondary_unit', 50)->nullable()->after('unit');
            }
            if (! Schema::hasColumn('products', 'unit_conversion_rate')) {
                $table->unsignedInteger('unit_conversion_rate')->default(1)->after('secondary_unit');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'business_sector')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('business_sector');
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter(
                ['barcode_type', 'secondary_unit', 'unit_conversion_rate'],
                fn ($c) => Schema::hasColumn('products', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
