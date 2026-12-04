<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reference', 50);
            $table->decimal('amount', 12, 0)->unsigned();
            $table->decimal('amount_paid', 12, 0)->unsigned()->default(0);
            $table->decimal('balance_due', 12, 0)->unsigned();
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('unpaid'); // unpaid, partial, paid, cancelled
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_debts');
    }
};
