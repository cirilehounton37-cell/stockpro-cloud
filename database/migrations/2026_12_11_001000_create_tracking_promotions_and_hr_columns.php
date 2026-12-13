<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'warranty_months')) {
                $table->unsignedSmallInteger('warranty_months')->default(0)->after('unit_conversion_rate');
            }
            if (! Schema::hasColumn('products', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('warranty_months');
            }
            if (! Schema::hasColumn('products', 'secondary_unit_price')) {
                $table->bigInteger('secondary_unit_price')->nullable()->after('expiry_date');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 50)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'job_title')) {
                $table->string('job_title', 100)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'hired_at')) {
                $table->date('hired_at')->nullable()->after('job_title');
            }
        });

        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('serial_number', 120);
            $table->string('imei', 60)->nullable();
            $table->string('status', 20)->default('in_stock'); // in_stock | sold | defective | returned
            $table->date('sold_at')->nullable();
            $table->date('warranty_expires_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'serial_number']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('batch_number', 80);
            $table->integer('quantity')->default(0);
            $table->date('expiry_date');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'expiry_date']);
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('discount_type', 20)->default('percent'); // percent | fixed
            $table->bigInteger('discount_value');
            $table->integer('min_quantity')->default(1);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('product_serials');

        Schema::table('users', function (Blueprint $table) {
            foreach (['phone', 'job_title', 'hired_at'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            foreach (['warranty_months', 'expiry_date', 'secondary_unit_price'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
