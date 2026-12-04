<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->nullOnDelete();
            $table->boolean('is_super_admin')->default(false)->after('password');
            $table->boolean('is_active')->default(true)->after('is_super_admin');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique(['slug']);
            $table->unique(['company_id', 'slug']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->text('description')->nullable()->after('designation');
            $table->foreignId('supplier_id')->nullable()->after('category_id')->constrained('suppliers')->nullOnDelete();
            $table->dropUnique(['reference']);
            $table->dropUnique(['barcode']);
            $table->unique(['company_id', 'reference']);
            $table->unique(['company_id', 'barcode']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->string('email')->nullable()->after('phone');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->string('email')->nullable()->after('phone');
            $table->string('company_name')->nullable()->after('name');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->decimal('global_discount', 12, 0)->unsigned()->default(0)->after('total_amount');
            $table->decimal('amount_tendered', 12, 0)->unsigned()->nullable()->after('amount_paid');
            $table->decimal('change_due', 12, 0)->unsigned()->default(0)->after('amount_tendered');
            $table->date('due_date')->nullable()->after('balance_due');
            $table->dropUnique(['invoice_number']);
            $table->unique(['company_id', 'invoice_number']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->date('due_date')->nullable()->after('balance_due');
            $table->dropUnique(['reference']);
            $table->unique(['company_id', 'reference']);
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->after('company_id')->constrained('users')->nullOnDelete();
            $table->string('receipt_number', 50)->nullable()->after('transaction_reference');
            $table->string('method', 50)->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique(['key']);
            $table->unique(['company_id', 'key']);
        });

        // Mise à niveau incrémentale des tables Spatie si elles ont été créées avant teams=true
        $teamKey = config('permission.column_names.team_foreign_key', 'company_id');
        if (! Schema::hasColumn('roles', $teamKey)) {
            Schema::table('roles', function (Blueprint $table) use ($teamKey) {
                $table->unsignedBigInteger($teamKey)->nullable()->after('id');
                $table->index($teamKey, 'roles_team_foreign_key_index');
                $table->dropUnique(['name', 'guard_name']);
                $table->unique([$teamKey, 'name', 'guard_name']);
            });
        }
        if (! Schema::hasColumn('model_has_permissions', $teamKey)) {
            Schema::table('model_has_permissions', function (Blueprint $table) use ($teamKey) {
                $table->unsignedBigInteger($teamKey)->default(1);
                $table->index($teamKey, 'model_has_permissions_team_foreign_key_index');
            });
        }
        if (! Schema::hasColumn('model_has_roles', $teamKey)) {
            Schema::table('model_has_roles', function (Blueprint $table) use ($teamKey) {
                $table->unsignedBigInteger($teamKey)->default(1);
                $table->index($teamKey, 'model_has_roles_team_foreign_key_index');
            });
        }

        $this->backfillExistingTenantData();
    }

    private function backfillExistingTenantData(): void
    {
        $hasAnyData = DB::table('users')->exists()
            || DB::table('products')->exists()
            || DB::table('categories')->exists()
            || DB::table('settings')->exists();

        if (! $hasAnyData) {
            return;
        }

        $companyName = 'StockPro Cloud';
        $rawName = DB::table('settings')->where('key', 'company_name')->value('value');
        if (is_string($rawName)) {
            $decoded = json_decode($rawName, true);
            if (is_array($decoded) && ! empty($decoded['value'])) {
                $companyName = (string) $decoded['value'];
            }
        }

        $companyId = DB::table('companies')->insertGetId([
            'name'                => $companyName,
            'slug'                => Str::slug($companyName) . '-1',
            'currency'            => 'XOF',
            'status'              => 'active',
            'plan_code'           => 'free',
            'default_stock_alert' => 5,
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        foreach ([
            'users',
            'categories',
            'products',
            'clients',
            'suppliers',
            'sales',
            'sale_items',
            'purchases',
            'purchase_items',
            'payments',
            'stock_movements',
            'settings',
        ] as $table) {
            DB::table($table)->whereNull('company_id')->update(['company_id' => $companyId]);
        }

        $teamKey = config('permission.column_names.team_foreign_key', 'company_id');
        DB::table('roles')->whereNull($teamKey)->update([$teamKey => $companyId]);
        DB::table('model_has_roles')->update([$teamKey => $companyId]);
        DB::table('model_has_permissions')->update([$teamKey => $companyId]);

        $defaults = [
            ['code' => 'cash', 'name' => 'Espèces', 'is_default' => true, 'sort_order' => 1],
            ['code' => 'mtn_momo', 'name' => 'MTN Mobile Money', 'is_default' => false, 'sort_order' => 2],
            ['code' => 'moov_money', 'name' => 'Moov Money', 'is_default' => false, 'sort_order' => 3],
            ['code' => 'celtiis', 'name' => 'Celtiis', 'is_default' => false, 'sort_order' => 4],
            ['code' => 'bank_transfer', 'name' => 'Virement bancaire', 'is_default' => false, 'sort_order' => 5],
            ['code' => 'credit', 'name' => 'Crédit', 'is_default' => false, 'sort_order' => 6],
        ];
        foreach ($defaults as $method) {
            DB::table('payment_methods')->insert([
                'company_id' => $companyId,
                'code'       => $method['code'],
                'name'       => $method['name'],
                'is_active'  => true,
                'is_default' => $method['is_default'],
                'sort_order' => $method['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Migration structurelle multi-entreprises non réversible en production sans perte de contexte.
    }
};
