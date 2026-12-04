<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\CustomerDebt;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Services\FinanceService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase6FinancesTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyAdmin(string $name = 'Finance Corp', string $email = 'fin@corp.test'): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => $name]);
        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Finance',
            'email'      => $email,
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_expenses_crud_period_filter_and_net_profit_calculation(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        TenantContext::runFor($company->id, function () use ($admin) {
            $cat = Category::create(['name' => 'Électronique', 'slug' => 'electronique']);
            $product = Product::create([
                'designation'    => 'Routeur WiFi',
                'category_id'    => $cat->id,
                'purchase_price' => 12000,
                'sale_price'     => 20000,
                'stock_quantity' => 10,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);

            // Vente : CA 40 000 F, Coût 24 000 F => Bénéfice brut 16 000 F
            app(SaleService::class)->createSale([
                'items'          => [['product_id' => $product->id, 'quantity' => 2, 'discount' => 0]],
                'payment_method' => 'cash',
                'amount_paid'    => 40000,
            ], $admin);
        });

        // Création d'une dépense de 5 500 F aujourd'hui
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'category'       => 'Électricité',
                'amount'         => 5500,
                'payment_method' => 'mtn_momo',
                'expense_date'   => now()->toDateString(),
                'description'    => 'Facture SBEE',
            ])
            ->assertRedirect(route('expenses.index'));

        $this->actingAs($admin)
            ->get(route('expenses.index', ['category' => 'Électricité']))
            ->assertOk()
            ->assertSee('5 500 FCFA')
            ->assertSee('Facture SBEE');

        // Vérification bénéfice net estimé = 16 000 - 5 500 = 10 500 FCFA
        TenantContext::runFor($company->id, function () {
            $summary = app(FinanceService::class)->summary(now()->startOfMonth(), now()->endOfMonth());
            $this->assertSame(40000, $summary['revenue']);
            $this->assertSame(24000, $summary['cogs']);
            $this->assertSame(16000, $summary['gross_profit']);
            $this->assertSame(5500, $summary['expenses_total']);
            $this->assertSame(10500, $summary['net_profit']);
        });

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('16 000 FCFA')
            ->assertSee('10 500 FCFA');
    }

    public function test_client_debt_recording_fifo_repayment_and_pdf_receipt(): void
    {
        [$company, $admin] = $this->createCompanyAdmin('Boutique Crédit', 'credit@corp.test');

        [$client, $product] = TenantContext::runFor($company->id, function () {
            $cat = Category::create(['name' => 'Divers', 'slug' => 'divers']);
            $p = Product::create([
                'designation'    => 'Onduleur 650VA',
                'category_id'    => $cat->id,
                'purchase_price' => 25000,
                'sale_price'     => 35000,
                'stock_quantity' => 5,
                'stock_alert'    => 1,
                'unit'           => 'pcs',
            ]);
            $c = Client::create(['name' => 'Amina D.', 'phone' => '+229 97 11 22 33']);

            return [$c, $p];
        });

        // 1. Vente à crédit de 35 000 F (payé 10 000 F => reste 25 000 F)
        $this->actingAs($admin)
            ->post(route('sales.store'), [
                'client_id'      => $client->id,
                'items'          => [['product_id' => $product->id, 'quantity' => 1, 'discount' => 0]],
                'payment_method' => 'credit',
                'amount_paid'    => 10000,
            ])
            ->assertRedirect();

        // 2. Enregistrement d'une dette client manuelle de 15 000 F
        $this->actingAs($admin)
            ->post(route('debts.client.store'), [
                'client_id'   => $client->id,
                'amount'      => 15000,
                'due_date'    => now()->addDays(10)->toDateString(),
                'description' => 'Solde reporté',
            ])
            ->assertRedirect(route('debts.index'));

        $this->actingAs($admin)
            ->get(route('debts.index'))
            ->assertOk()
            ->assertSee('40 000 FCFA');

        // 3. Paiement partiel de 30 000 F : solde d'abord la vente (25 000 F) puis 5 000 F sur la dette manuelle (reste 10 000 F)
        $this->actingAs($admin)
            ->post(route('clients.pay', $client), [
                'amount' => 30000,
                'method' => 'moov_money',
            ])
            ->assertRedirect();

        TenantContext::runFor($company->id, function () use ($client) {
            $sale = Sale::where('client_id', $client->id)->firstOrFail();
            $debt = CustomerDebt::where('client_id', $client->id)->firstOrFail();

            $this->assertSame(0, $sale->balance_due);
            $this->assertSame(10000, $debt->balance_due);
            $this->assertSame('partial', $debt->status);
            $this->assertSame(10000, app(FinanceService::class)->totalClientReceivables());
        });

        // 4. Reçu PDF de paiement généré sans erreur
        $payment = TenantContext::runFor($company->id, fn () => Payment::latest('id')->firstOrFail());
        $this->assertNotNull($payment->receipt_number);

        $response = $this->actingAs($admin)->get(route('payments.receipt', $payment));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }
}
