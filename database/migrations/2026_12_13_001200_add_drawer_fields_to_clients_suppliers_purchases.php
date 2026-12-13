<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'city')) {
                $table->string('city', 100)->nullable()->after('address');
            }
            if (! Schema::hasColumn('clients', 'notes')) {
                $table->text('notes')->nullable()->after('city');
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            if (! Schema::hasColumn('suppliers', 'city')) {
                $table->string('city', 100)->nullable()->after('address');
            }
            if (! Schema::hasColumn('suppliers', 'notes')) {
                $table->text('notes')->nullable()->after('city');
            }
        });

        Schema::table('purchases', function (Blueprint $table) {
            if (! Schema::hasColumn('purchases', 'purchase_date')) {
                $table->date('purchase_date')->nullable()->after('reference');
            }
            if (! Schema::hasColumn('purchases', 'invoice_number')) {
                $table->string('invoice_number', 100)->nullable()->after('purchase_date');
            }
            if (! Schema::hasColumn('purchases', 'discount')) {
                $table->decimal('discount', 12, 0)->unsigned()->default(0)->after('total_amount');
            }
            if (! Schema::hasColumn('purchases', 'notes')) {
                $table->text('notes')->nullable()->after('due_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            foreach (['purchase_date', 'invoice_number', 'discount', 'notes'] as $col) {
                if (Schema::hasColumn('purchases', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            foreach (['city', 'notes'] as $col) {
                if (Schema::hasColumn('suppliers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('clients', function (Blueprint $table) {
            foreach (['city', 'notes'] as $col) {
                if (Schema::hasColumn('clients', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
