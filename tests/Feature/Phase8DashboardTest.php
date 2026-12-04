<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase8DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_all_real_kpis_charts_and_alerts(): void
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Dash Pro']);
        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Dash',
            'email'      => 'dash@corp.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, fn () => $admin->assignRole('admin'));

        TenantContext::runFor($company->id, function () use ($admin) {
            $cat = Category::create(['name' => 'Téléphones', 'slug' => 'telephones']);
            $sup = Supplier::create(['name' => 'Grossiste X']);
            $cli = Client::create(['name' => 'Client Fidèle']);

            $p1 = Product::create([
                'designation'    => 'Galaxy A15',
                'category_id'    => $cat->id,
                'purchase_price' => 80000,
                'sale_price'     => 100000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);
            Product::create([
                'designation'    => 'Câble Low',
                'category_id'    => $cat->id,
                'purchase_price' => 500,
                'sale_price'     => 1500,
                'stock_quantity' => 2,
                'stock_alert'    => 5,
                'unit'           => 'pcs',
            ]);
            Product::create([
                'designation'    => 'Écouteurs Rupture',
                'category_id'    => $cat->id,
                'purchase_price' => 2000,
                'sale_price'     => 4000,
                'stock_quantity' => 0,
                'stock_alert'    => 3,
                'unit'           => 'pcs',
            ]);

            app(PurchaseService::class)->createPurchase([
                'supplier_id'    => $sup->id,
                'items'          => [['product_id' => $p1->id, 'quantity' => 2, 'unit_cost' => 80000]],
                'amount_paid'    => 160000,
                'payment_method' => 'cash',
            ], $admin);

            app(SaleService::class)->createSale([
                'client_id'      => $cli->id,
                'items'          => [['product_id' => $p1->id, 'quantity' => 1, 'discount' => 0]],
                'payment_method' => 'cash',
                'amount_paid'    => 70000,
            ], $admin);

            Expense::create([
                'user_id'        => $admin->id,
                'category'       => 'Transport',
                'amount'         => 5000,
                'payment_method' => 'cash',
                'expense_date'   => now()->toDateString(),
            ]);
        });

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('100 000 FCFA')   // CA du jour & mois
            ->assertSee('20 000 FCFA')    // Bénéfice brut
            ->assertSee('15 000 FCFA')    // Bénéfice net estimé (20000 - 5000)
            ->assertSee('160 000 FCFA')   // Achats du mois
            ->assertSee('30 000 FCFA')    // Dettes clients (100000 - 70000)
            ->assertSee('Câble Low')      // Alerte stock faible
            ->assertSee('Écouteurs Rupture') // Alerte rupture
            ->assertSee('Galaxy A15');    // Top produit + dernière vente
    }
}
