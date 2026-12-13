<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 50);
            $table->string('status', 20)->default('open'); // open | closed
            $table->bigInteger('opening_amount')->default(0);
            $table->bigInteger('expected_cash_amount')->default(0);
            $table->bigInteger('expected_total_amount')->default(0);
            $table->bigInteger('closing_counted_amount')->nullable();
            $table->bigInteger('discrepancy_amount')->nullable();
            $table->text('notes')->nullable();
            $table->text('discrepancy_note')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'status']);
        });

        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'cash_session_id')) {
                $table->foreignId('cash_session_id')->nullable()->after('user_id')->constrained('cash_sessions')->nullOnDelete();
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'cash_session_id')) {
                $table->foreignId('cash_session_id')->nullable()->after('user_id')->constrained('cash_sessions')->nullOnDelete();
            }
        });

        Schema::create('inventory_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('reference', 50);
            $table->string('status', 20)->default('draft'); // draft | completed
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_session_id')->constrained('inventory_sessions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('expected_quantity')->default(0);
            $table->integer('counted_quantity')->default(0);
            $table->integer('variance')->default(0);
            $table->bigInteger('unit_cost')->default(0);
            $table->bigInteger('variance_value')->default(0);
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['inventory_session_id', 'product_id']);
        });

        Schema::create('stock_losses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30); // damaged | lost | expired | theft | other
            $table->integer('quantity');
            $table->bigInteger('unit_cost')->default(0);
            $table->bigInteger('loss_value')->default(0);
            $table->string('reason', 255);
            $table->date('loss_date');
            $table->timestamps();

            $table->index(['company_id', 'loss_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_losses');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_sessions');

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'cash_session_id')) {
                $table->dropConstrainedForeignId('cash_session_id');
            }
        });
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'cash_session_id')) {
                $table->dropConstrainedForeignId('cash_session_id');
            }
        });

        Schema::dropIfExists('cash_sessions');
    }
};
