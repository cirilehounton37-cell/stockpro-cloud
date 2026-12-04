<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CompanyProvisioningService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class MultiTenantArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompanyWithAdmin(string $name, string $email): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => $name]);

        $admin = User::create([
            'company_id'     => $company->id,
            'name'           => "Admin {$name}",
            'email'          => $email,
            'password'       => Hash::make('password123'),
            'is_super_admin' => false,
            'is_active'      => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_fail_closed_when_no_tenant_context_is_set(): void
    {
        [$companyA] = $this->makeCompanyWithAdmin('Alpha SARL', 'admin@alpha.test');

        TenantContext::runFor($companyA->id, function () {
            $cat = Category::create(['name' => 'Informatique', 'slug' => 'informatique']);
            Product::create([
                'designation'    => 'Clavier USB',
                'reference'      => 'REF-001',
                'barcode'        => '111222333',
                'category_id'    => $cat->id,
                'purchase_price' => 3000,
                'sale_price'     => 5000,
                'stock_quantity' => 10,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);
        });

        TenantContext::clear();
        $this->assertCount(0, Product::all());
        $this->assertCount(0, Category::all());

        $this->expectException(RuntimeException::class);
        Category::create(['name' => 'Orphelin', 'slug' => 'orphelin']);
    }

    public function test_companies_are_strictly_isolated_and_can_share_references(): void
    {
        [$companyA, $adminA] = $this->makeCompanyWithAdmin('Boutique A', 'a@boutique.test');
        [$companyB, $adminB] = $this->makeCompanyWithAdmin('Boutique B', 'b@boutique.test');

        $productA = TenantContext::runFor($companyA->id, function () {
            $cat = Category::create(['name' => 'Téléphones', 'slug' => 'telephones']);

            return Product::create([
                'designation'    => 'Téléphone A',
                'reference'      => 'REF-COMMUN',
                'barcode'        => 'BAR-COMMUN',
                'category_id'    => $cat->id,
                'purchase_price' => 50000,
                'sale_price'     => 75000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);
        });

        $productB = TenantContext::runFor($companyB->id, function () {
            $cat = Category::create(['name' => 'Téléphones', 'slug' => 'telephones']);

            return Product::create([
                'designation'    => 'Téléphone B',
                'reference'      => 'REF-COMMUN',
                'barcode'        => 'BAR-COMMUN',
                'category_id'    => $cat->id,
                'purchase_price' => 40000,
                'sale_price'     => 60000,
                'stock_quantity' => 3,
                'stock_alert'    => 5,
                'unit'           => 'pcs',
            ]);
        });

        // Company A ne voit que ses propres produits via HTTP
        $this->actingAs($adminA)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Téléphone A')
            ->assertDontSee('Téléphone B');

        // Company A ne peut pas modifier le produit de Company B
        $this->actingAs($adminA)
            ->get(route('products.edit', $productB))
            ->assertNotFound();

        // Company A ne peut pas modifier un utilisateur de Company B
        $this->actingAs($adminA)
            ->get(route('admin.users.edit', $adminB))
            ->assertForbidden();

        // Company A ne peut pas vendre le produit de Company B
        $this->actingAs($adminA)
            ->post(route('sales.store'), [
                'items'          => [['product_id' => $productB->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_paid'    => 60000,
            ])
            ->assertSessionHasErrors('items.0.product_id');

        $this->assertNotEquals($productA->id, $productB->id);
    }

    public function test_low_stock_filter_and_dashboard_queries_work_cleanly(): void
    {
        [$company, $admin] = $this->makeCompanyWithAdmin('Electro Pro', 'admin@electro.test');

        TenantContext::runFor($company->id, function () use ($admin) {
            $cat = Category::create(['name' => 'Câbles', 'slug' => 'cables']);
            $pLow = Product::create([
                'designation'    => 'Câble HDMI (Faible)',
                'reference'      => 'HDMI-1',
                'category_id'    => $cat->id,
                'purchase_price' => 1000,
                'sale_price'     => 2500,
                'stock_quantity' => 2,
                'stock_alert'    => 5,
                'unit'           => 'pcs',
            ]);
            Product::create([
                'designation'    => 'Câble RJ45 (OK)',
                'reference'      => 'RJ45-1',
                'category_id'    => $cat->id,
                'purchase_price' => 500,
                'sale_price'     => 1500,
                'stock_quantity' => 25,
                'stock_alert'    => 5,
                'unit'           => 'pcs',
            ]);
            Product::create([
                'designation'    => 'Adaptateur (Rupture)',
                'reference'      => 'ADP-1',
                'category_id'    => $cat->id,
                'purchase_price' => 800,
                'sale_price'     => 2000,
                'stock_quantity' => 0,
                'stock_alert'    => 3,
                'unit'           => 'pcs',
            ]);

            $client = Client::create(['name' => 'Client Test', 'phone' => '01020304']);
            Supplier::create(['name' => 'Fournisseur Test', 'company_name' => 'TechGross']);
            Expense::create([
                'user_id'        => $admin->id,
                'category'       => 'Transport',
                'amount'         => 1500,
                'payment_method' => 'cash',
                'expense_date'   => now()->toDateString(),
            ]);

            app(SaleService::class)->createSale([
                'client_id'      => $client->id,
                'payment_method' => 'mtn_momo',
                'amount_paid'    => 2500,
                'items'          => [['product_id' => $pLow->id, 'quantity' => 1, 'discount' => 0]],
            ], $admin);

            AuditService::log('test.action', 'Test audit log', $pLow);
        });

        // Filtre stock=low_stock (ancien bug SQL)
        $this->actingAs($admin)
            ->get(route('products.index', ['stock' => 'low_stock']))
            ->assertOk()
            ->assertSee('Câble HDMI (Faible)')
            ->assertDontSee('Câble RJ45 (OK)')
            ->assertDontSee('Adaptateur (Rupture)');

        // Dashboard (ancien CAST AS SIGNED)
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 500 FCFA');

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action'     => 'test.action',
        ]);
    }

    public function test_super_admin_cannot_access_private_company_workspace_and_suspended_company_is_blocked(): void
    {
        [$company, $admin] = $this->makeCompanyWithAdmin('Shop Susp', 'admin@susp.test');

        $superAdmin = User::create([
            'company_id'     => null,
            'name'           => 'Super Admin',
            'email'          => 'super@stockpro.cloud',
            'password'       => Hash::make('password123'),
            'is_super_admin' => true,
            'is_active'      => true,
        ]);

        // Le super admin ne doit pas accéder automatiquement aux données privées d'une entreprise
        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('products.index'))
            ->assertForbidden();

        // Entreprise suspendue -> accès bloqué et session fermée
        $company->update(['status' => Company::STATUS_SUSPENDED]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
