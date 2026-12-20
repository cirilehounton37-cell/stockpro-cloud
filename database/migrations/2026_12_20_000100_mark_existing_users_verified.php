<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marque les comptes utilisateurs déjà créés avant l'activation SMTP comme vérifiés
     * afin de ne bloquer aucun client existant lors de la mise en production.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->whereNull('email_verified_at')
                ->update(['email_verified_at' => now()]);
        }
    }

    public function down(): void
    {
        // Action de sécurisation transitoire non destructive
    }
};
