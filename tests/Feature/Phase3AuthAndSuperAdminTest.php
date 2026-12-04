<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase3AuthAndSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_stockpro_cloud_showcase(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('STOCKPRO')
            ->assertSee('CLOUD')
            ->assertSee('Réassorts sans faille')
            ->assertSee('demarrerAcces');
    }

    public function test_company_onboarding_via_register_provisions_company_roles_and_payments(): void
    {
        $response = $this->post('/register', [
            'company_name'          => 'Tech Benin SARL',
            'company_phone'         => '+229 97 00 00 00',
            'name'                  => 'Jean Dupont',
            'email'                 => 'jean@techbenin.bj',
            'password'              => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'jean@techbenin.bj')->firstOrFail();
        $this->assertNotNull($user->company_id);
        $this->assertFalse($user->isSuperAdmin());

        $company = Company::findOrFail($user->company_id);
        $this->assertSame('Tech Benin SARL', $company->name);

        TenantContext::runFor($company->id, function () use ($user) {
            $this->assertTrue($user->hasRole('admin'));
        });

        $this->assertDatabaseHas('payment_methods', [
            'company_id' => $company->id,
            'code'       => 'mtn_momo',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action'     => 'company.registered',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_super_admin_workflow_and_privacy_isolation(): void
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Boutique Privée']);
        $companyAdmin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Privé',
            'email'      => 'admin@prive.bj',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        $superAdmin = User::create([
            'company_id'     => null,
            'name'           => 'Super Admin',
            'email'          => 'super@stockpro.cloud',
            'password'       => Hash::make('password123'),
            'is_super_admin' => true,
            'is_active'      => true,
        ]);

        // Un utilisateur d'entreprise ne peut pas accéder à /super-admin
        $this->actingAs($companyAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();

        $this->post('/logout');

        // Connexion Super Admin redirige vers /super-admin
        $this->post('/login', [
            'email'    => 'super@stockpro.cloud',
            'password' => 'password123',
        ])->assertRedirect(route('super-admin.dashboard', absolute: false));

        // Consultation plateforme & fiche générale entreprise
        $this->actingAs($superAdmin)->get(route('super-admin.dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('super-admin.companies.index'))->assertOk()->assertSee('Boutique Privée');
        $this->actingAs($superAdmin)->get(route('super-admin.companies.show', $company))->assertOk()->assertSee('Confidentialité SaaS');

        // Suspension d'entreprise journalisée
        $this->actingAs($superAdmin)
            ->post(route('super-admin.companies.toggle-status', $company))
            ->assertRedirect();

        $company->refresh();
        $this->assertSame(Company::STATUS_SUSPENDED, $company->status);
        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action'     => 'super_admin.company_status_changed',
        ]);

        // Paramètres globaux + fermeture des inscriptions
        $this->actingAs($superAdmin)
            ->put(route('super-admin.settings.update'), [
                'platform_name'      => 'STOCKPRO CLOUD',
                'support_email'      => 'support@stockpro.cloud',
                'support_phone'      => '+229 01 02 03 04',
                'default_plan'       => 'starter',
                'trial_days'         => 30,
                'registrations_open' => '0',
            ])
            ->assertRedirect(route('super-admin.settings.edit'));

        $this->assertFalse((bool) PlatformSetting::getValue('registrations_open'));

        // Demande d'accès support exceptionnel journalisée
        $this->actingAs($superAdmin)
            ->post(route('super-admin.companies.support-access', $company), [
                'reason' => 'Vérification suite à un ticket de facturation client.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action'     => 'super_admin.support_access_requested',
        ]);

        $this->assertGreaterThan(0, AuditLog::count());
    }
}
