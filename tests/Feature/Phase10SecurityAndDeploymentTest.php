<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\Expense;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase10SecurityAndDeploymentTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyWithAdmin(string $name, string $email): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => $name]);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin ' . $name,
            'email'      => $email,
            'password'   => Hash::make('Password123!'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    }

    public function test_unauthenticated_users_are_blocked_from_all_private_routes(): void
    {
        $protectedGetRoutes = [
            '/dashboard',
            '/categories',
            '/products',
            '/sales',
            '/clients',
            '/suppliers',
            '/purchases',
            '/stock',
            '/expenses',
            '/debts',
            '/reports',
            '/audit',
            '/settings',
            '/settings/backup',
            '/admin/users',
            '/admin/roles',
            '/super-admin',
        ];

        foreach ($protectedGetRoutes as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_cross_tenant_idor_attempts_are_strictly_blocked(): void
    {
        [$companyA, $adminA] = $this->createCompanyWithAdmin('Entreprise A', 'admin-a@test.local');
        [$companyB, $adminB] = $this->createCompanyWithAdmin('Entreprise B', 'admin-b@test.local');

        $recordsA = TenantContext::runFor($companyA->id, function () use ($adminA) {
            $cat = Category::create(['name' => 'Cat A', 'slug' => 'cat-a']);
            $product = Product::create([
                'category_id'    => $cat->id,
                'designation'    => 'Produit Confidentiel A',
                'reference'      => 'A-100',
                'purchase_price' => 5000,
                'sale_price'     => 7500,
                'stock_quantity' => 20,
                'stock_alert'    => 3,
                'unit'           => 'pièce',
            ]);
            $client = Client::create(['name' => 'Client A', 'phone' => '01010101']);
            $supplier = Supplier::create(['name' => 'Fournisseur A', 'phone' => '02020202']);
            $expense = Expense::create([
                'user_id'        => $adminA->id,
                'category'       => 'Loyer',
                'label'          => 'Loyer Bureau A',
                'amount'         => 150000,
                'expense_date'   => now()->toDateString(),
                'payment_method' => 'cash',
            ]);
            $pm = PaymentMethod::first();

            return compact('cat', 'product', 'client', 'supplier', 'expense', 'pm');
        });

        // L'admin B ne peut accéder à aucune ressource de A (404 via GlobalScope avant binding)
        $this->actingAs($adminB)->get(route('products.show', $recordsA['product']->id))->assertNotFound();
        $this->actingAs($adminB)->delete(route('products.destroy', $recordsA['product']->id))->assertNotFound();
        $this->actingAs($adminB)->get(route('categories.show', $recordsA['cat']->id))->assertNotFound();
        $this->actingAs($adminB)->get(route('clients.show', $recordsA['client']->id))->assertNotFound();
        $this->actingAs($adminB)->get(route('clients.statement', $recordsA['client']->id))->assertNotFound();
        $this->actingAs($adminB)->get(route('suppliers.show', $recordsA['supplier']->id))->assertNotFound();
        $this->actingAs($adminB)->get(route('expenses.edit', $recordsA['expense']->id))->assertNotFound();
        $this->actingAs($adminB)->post(route('settings.payment-methods.toggle', $recordsA['pm']->id))->assertNotFound();

        // L'admin B ne peut pas modifier un utilisateur de A
        $this->actingAs($adminB)->get(route('admin.users.edit', $adminA->id))->assertForbidden();
        $this->actingAs($adminB)->delete(route('admin.users.destroy', $adminA->id))->assertForbidden();

        // L'admin d'entreprise ne peut pas accéder au panneau Super Admin
        $this->actingAs($adminA)->get('/super-admin')->assertForbidden();

        // Les données de A sont intactes
        $this->assertDatabaseHas('products', [
            'id'         => $recordsA['product']->id,
            'company_id' => $companyA->id,
            'deleted_at' => null,
        ]);
    }

    public function test_role_permissions_and_mass_assignment_protection(): void
    {
        [$company, $admin] = $this->createCompanyWithAdmin('Boutique Sécurisée', 'admin@secu.local');

        $seller = User::create([
            'company_id' => $company->id,
            'name'       => 'Vendeur Test',
            'email'      => 'vendeur@secu.local',
            'password'   => Hash::make('Password123!'),
            'is_active'  => true,
        ]);
        TenantContext::runFor($company->id, fn () => $seller->assignRole('vendeur'));

        // Un vendeur ne peut ni gérer les paramètres, ni voir les dépenses/audit/utilisateurs
        $this->actingAs($seller)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($seller)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('products.create'))->assertForbidden();

        // Tentative de création d'un utilisateur avec rôle hors entreprise ou is_super_admin ignorée/rejetée
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name'                  => 'Pirate',
            'email'                 => 'pirate@secu.local',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'vendeur',
            'is_super_admin'        => true,
            'company_id'            => 99999,
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'pirate@secu.local')->firstOrFail();
        $this->assertFalse((bool) $created->is_super_admin);
        $this->assertSame($company->id, (int) $created->company_id);
    }

    public function test_suspended_company_blocks_access_immediately(): void
    {
        [$company, $admin] = $this->createCompanyWithAdmin('Entreprise Suspendue', 'admin@suspendue.local');

        $company->update(['status' => Company::STATUS_SUSPENDED]);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/login');
    }
}
