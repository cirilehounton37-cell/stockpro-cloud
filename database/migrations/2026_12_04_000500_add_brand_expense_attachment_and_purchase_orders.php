<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'brand')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('brand', 100)->nullable()->after('designation');
            });
        }

        if (! Schema::hasColumn('expenses', 'attachment_path')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->string('attachment_path')->nullable()->after('reference');
            });
        }

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('status', 20)->default('received')->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'brand')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('brand');
            });
        }

        if (Schema::hasColumn('expenses', 'attachment_path')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('attachment_path');
            });
        }
    }
};
