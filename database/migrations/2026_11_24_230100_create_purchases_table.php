<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('status')->default('received');
            $table->timestamp('cancelled_at')->nullable();
            $table->decimal('total_amount', 12, 0)->unsigned();
            $table->decimal('amount_paid', 12, 0)->unsigned()->default(0);
            $table->decimal('balance_due', 12, 0)->unsigned()->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};