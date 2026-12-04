<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Initialise les rôles, permissions, moyens de paiement et paramètres
 * lors de la création d'une nouvelle entreprise sur STOCKPRO CLOUD.
 */
class CompanyProvisioningService
{
    public function createCompany(array $attributes): Company
    {
        $baseSlug = Str::slug($attributes['name']) ?: 'entreprise';
        $slug = $baseSlug;
        $suffix = 1;
        while (Company::where('slug', $slug)->exists()) {
            $suffix++;
            $slug = "{$baseSlug}-{$suffix}";
        }

        $company = Company::create([
            'name'                => $attributes['name'],
            'slug'                => $slug,
            'email'               => $attributes['email'] ?? null,
            'phone'               => $attributes['phone'] ?? null,
            'address'             => $attributes['address'] ?? null,
            'currency'            => $attributes['currency'] ?? 'XOF',
            'status'              => Company::STATUS_ACTIVE,
            'plan_code'           => $attributes['plan_code'] ?? 'free',
            'default_stock_alert' => $attributes['default_stock_alert'] ?? 5,
        ]);

        $this->provisionDefaults($company);

        return $company;
    }

    public function provisionDefaults(Company $company): void
    {
        TenantContext::runFor($company->id, function () use ($company) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach (array_keys(PermissionCatalog::all()) as $permName) {
                Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            }

            $teamKey = config('permission.column_names.team_foreign_key', 'company_id');

            $adminRole = Role::firstOrCreate([
                $teamKey     => $company->id,
                'name'       => 'admin',
                'guard_name' => 'web',
            ]);
            $adminRole->syncPermissions(Permission::all());

            foreach (PermissionCatalog::defaults() as $roleName => $permissions) {
                $role = Role::firstOrCreate([
                    $teamKey     => $company->id,
                    'name'       => $roleName,
                    'guard_name' => 'web',
                ]);
                if ($role->permissions()->count() === 0) {
                    $role->syncPermissions($permissions);
                }
            }

            $methods = [
                ['code' => 'cash', 'name' => 'Espèces', 'is_default' => true, 'sort_order' => 1],
                ['code' => 'mtn_momo', 'name' => 'MTN Mobile Money', 'is_default' => false, 'sort_order' => 2],
                ['code' => 'moov_money', 'name' => 'Moov Money', 'is_default' => false, 'sort_order' => 3],
                ['code' => 'celtiis', 'name' => 'Celtiis', 'is_default' => false, 'sort_order' => 4],
                ['code' => 'bank_transfer', 'name' => 'Virement bancaire', 'is_default' => false, 'sort_order' => 5],
                ['code' => 'credit', 'name' => 'Crédit', 'is_default' => false, 'sort_order' => 6],
            ];

            foreach ($methods as $method) {
                PaymentMethod::firstOrCreate(
                    ['company_id' => $company->id, 'code' => $method['code']],
                    [
                        'name'       => $method['name'],
                        'is_active'  => true,
                        'is_default' => $method['is_default'],
                        'sort_order' => $method['sort_order'],
                    ]
                );
            }

            $settings = [
                'company_name'    => ['value' => $company->name],
                'company_address' => ['value' => $company->address ?? ''],
                'company_phone'   => ['value' => $company->phone ?? ''],
                'company_email'   => ['value' => $company->email ?? ''],
                'currency'        => ['code' => $company->currency ?? 'XOF'],
            ];

            foreach ($settings as $key => $val) {
                Setting::firstOrCreate(
                    ['company_id' => $company->id, 'key' => $key],
                    ['value' => json_encode($val)]
                );
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }
}
