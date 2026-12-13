<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase9UiSettingsAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyAdmin(string $name = 'Entreprise Alpha', string $email = 'admin@alpha.test'): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => $name]);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin ' . $name,
            'email'      => $email,
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_responsive_navy_sidebar_navigation_renders_across_main_modules(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        foreach (['/dashboard', '/reports', '/debts', '/expenses', '/settings', '/audit', '/products', '/sales', '/purchases', '/clients', '/suppliers', '/cash', '/inventory', '/stores'] as $uri) {
            $response = $this->actingAs($admin)->get($uri);
            $response->assertOk();
            $response->assertSee('bg-[#14213D]', false);
            $response->assertSee('bg-[#10B981]', false);
            $response->assertSee('<svg aria-hidden="true"', false);
            $response->assertSee('Dettes & Crédits');
            $response->assertSee('Dépenses');
            $response->assertSee('Rapports & Exports');
            $response->assertSee("Journal d'activité", false);
        }
    }

    public function test_settings_full_width_update_including_logo_and_preferences(): void
    {
        Storage::fake('public');
        [$company, $admin] = $this->createCompanyAdmin();

        $settingsPage = $this->actingAs($admin)->get(route('settings.edit'));
        $settingsPage->assertOk();
        $settingsPage->assertDontSee('max-w-2xl');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $logo = UploadedFile::fake()->createWithContent('logo.png', $pngBytes);

        $response = $this->actingAs($admin)->put(route('settings.update'), [
            'company_name'        => 'Alpha Distribution SARL',
            'company_phone'       => '+229 01 90 00 00',
            'company_email'       => 'contact@alpha.bj',
            'company_address'     => 'Cotonou, Haie Vive',
            'currency'            => 'XOF',
            'invoice_footer'      => 'Merci pour votre fidélité !',
            'default_stock_alert' => 12,
            'compact_sidebar'     => '1',
            'items_per_page'      => 50,
            'logo'                => $logo,
        ]);

        $response->assertRedirect(route('settings.edit'));

        $company->refresh();
        $this->assertSame('Alpha Distribution SARL', $company->name);
        $this->assertSame('contact@alpha.bj', $company->email);
        $this->assertSame('XOF', $company->currency);
        $this->assertSame('Merci pour votre fidélité !', $company->invoice_footer);
        $this->assertSame(12, $company->default_stock_alert);
        $this->assertTrue((bool) ($company->settings['compact_sidebar'] ?? false));
        $this->assertSame(50, (int) ($company->settings['items_per_page'] ?? 0));
        $this->assertNotNull($company->logo_path);
        Storage::disk('public')->assertExists($company->logo_path);

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action'     => 'settings.updated',
        ]);
    }

    public function test_admin_can_add_set_default_and_toggle_payment_methods(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        $this->actingAs($admin)
            ->post(route('settings.payment-methods.store'), [
                'name'       => 'Wave Money',
                'is_default' => '1',
            ])
            ->assertRedirect(route('settings.edit'));

        $method = TenantContext::runFor($company->id, fn () => PaymentMethod::where('name', 'Wave Money')->firstOrFail());
        $this->assertTrue($method->is_active);
        $this->assertTrue($method->is_default);

        // Apparaît dans la caisse de vente
        $this->actingAs($admin)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Wave Money');

        // Désactivation
        $this->actingAs($admin)
            ->post(route('settings.payment-methods.toggle', $method))
            ->assertRedirect(route('settings.edit'));

        $method->refresh();
        $this->assertFalse($method->is_active);
    }

    public function test_company_json_backup_is_strictly_isolated_to_own_company(): void
    {
        [$companyA, $adminA] = $this->createCompanyAdmin('Alpha SA', 'admin@alpha.test');
        [$companyB, $adminB] = $this->createCompanyAdmin('Beta SARL', 'admin@beta.test');

        TenantContext::runFor($companyA->id, function () {
            $cat = Category::create(['name' => 'Cat Alpha', 'slug' => 'cat-alpha']);
            Product::create([
                'category_id'    => $cat->id,
                'designation'    => 'Produit Alpha',
                'reference'      => 'ALP-001',
                'purchase_price' => 1000,
                'sale_price'     => 1500,
                'stock_quantity' => 10,
                'stock_alert'    => 2,
                'unit'           => 'pièce',
            ]);
        });

        TenantContext::runFor($companyB->id, function () {
            $cat = Category::create(['name' => 'Cat Beta', 'slug' => 'cat-beta']);
            Product::create([
                'category_id'    => $cat->id,
                'designation'    => 'Produit Secret Beta',
                'reference'      => 'BET-999',
                'purchase_price' => 2000,
                'sale_price'     => 3000,
                'stock_quantity' => 5,
                'stock_alert'    => 1,
                'unit'           => 'pièce',
            ]);
        });

        $response = $this->actingAs($adminA)->get(route('settings.backup'));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/json; charset=UTF-8');

        $json = $response->streamedContent();
        $decoded = json_decode($json, true);

        $this->assertIsArray($decoded);
        $this->assertSame('Alpha SA', $decoded['company']['name']);
        $this->assertStringContainsString('Produit Alpha', $json);
        $this->assertStringNotContainsString('Produit Secret Beta', $json);
        $this->assertStringNotContainsString('Beta SARL', $json);

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $companyA->id,
            'action'     => 'settings.backup_downloaded',
        ]);
    }

    public function test_company_audit_log_is_scoped_and_enforces_permission(): void
    {
        [$companyA, $adminA] = $this->createCompanyAdmin('Alpha SA', 'admin@alpha.test');
        [$companyB, $adminB] = $this->createCompanyAdmin('Beta SARL', 'admin@beta.test');

        $audit = app(AuditService::class);
        $audit->log('custom.alpha', 'Action visible uniquement pour Alpha', null, [], $companyA->id, $adminA->id);
        $audit->log('custom.beta', 'Action secrète de Beta', null, [], $companyB->id, $adminB->id);

        $this->actingAs($adminA)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Action visible uniquement pour Alpha')
            ->assertDontSee('Action secrète de Beta');

        $seller = User::create([
            'company_id' => $companyA->id,
            'name'       => 'Vendeur Alpha',
            'email'      => 'vendeur@alpha.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);
        TenantContext::runFor($companyA->id, fn () => $seller->assignRole('vendeur'));

        $this->actingAs($seller)
            ->get(route('audit.index'))
            ->assertForbidden();
    }
}
