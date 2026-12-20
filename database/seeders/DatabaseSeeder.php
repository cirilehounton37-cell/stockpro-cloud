<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Initialise la plateforme STOCKPRO CLOUD et une entreprise de démonstration.
     */
    public function run(): void
    {
        if (PlatformSetting::getValue('initial_seed_completed') === '1'
            || (User::query()->where('is_super_admin', true)->exists() && Company::query()->exists())) {
            PlatformSetting::setValue('initial_seed_completed', '1');
            return;
        }

        PlatformSetting::setValue('platform_name', 'STOCKPRO CLOUD');
        PlatformSetting::setValue('support_email', 'support@stockpro.cloud');
        PlatformSetting::setValue('registrations_open', true);
        PlatformSetting::setValue('default_plan', 'free');
        PlatformSetting::setValue('trial_days', 14);

        User::firstOrCreate(
            ['email' => env('SUPER_ADMIN_EMAIL', 'superadmin@stockpro.cloud')],
            [
                'company_id'        => null,
                'name'              => 'Super Administrateur',
                'email_verified_at' => now(),
                'password'          => Hash::make(env('SUPER_ADMIN_PASSWORD', '123456789')),
                'is_super_admin'    => true,
                'is_active'         => true,
            ]
        );

        $company = Company::where('slug', 'stockpro-demo')->first()
            ?: app(CompanyProvisioningService::class)->createCompany([
                'name'    => 'StockPro Demo',
                'email'   => env('ADMIN_EMAIL', 'admin@stockpro.cloud'),
                'phone'   => '+229 00 00 00 00',
                'address' => 'Cotonou, Bénin',
            ]);

        TenantContext::runFor($company->id, function () use ($company) {
            $admin = User::firstOrCreate(
                ['email' => env('ADMIN_EMAIL', 'admin@stockpro.cloud')],
                [
                    'company_id'        => $company->id,
                    'name'              => 'Administrateur',
                    'email_verified_at' => now(),
                    'password'          => Hash::make(env('ADMIN_PASSWORD', '123456789')),
                    'is_active'         => true,
                ]
            );
            $admin->assignRole('admin');

            foreach (['gerant', 'vendeur', 'comptable'] as $roleName) {
                $staff = User::firstOrCreate(
                    ['email' => "{$roleName}@stockpro.cloud"],
                    [
                        'company_id'        => $company->id,
                        'name'              => ucfirst($roleName),
                        'email_verified_at' => now(),
                        'password'          => Hash::make('password'),
                        'is_active'         => true,
                    ]
                );
                $staff->assignRole($roleName);
            }
        });

        PlatformSetting::setValue('initial_seed_completed', '1');
    }
}
