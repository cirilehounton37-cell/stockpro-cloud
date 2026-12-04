<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase7DocumentsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_pdf_documents_and_excel_and_pdf_reports_work(): void
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Docs & Reports SARL']);
        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Docs',
            'email'      => 'docs@corp.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, fn () => $admin->assignRole('admin'));

        [$client, $supplier, $sale, $purchase, $movement] = TenantContext::runFor($company->id, function () use ($admin) {
            $cat = Category::create(['name' => 'Matériel', 'slug' => 'materiel']);
            $sup = Supplier::create(['name' => 'Fournisseur Alpha', 'company_name' => 'Alpha Import']);
            $cli = Client::create(['name' => 'Client Beta', 'phone' => '+229 90 90 90 90']);
            $prod = Product::create([
                'designation'    => 'Écran 24 pouces',
                'reference'      => 'SCR-24',
                'category_id'    => $cat->id,
                'supplier_id'    => $sup->id,
                'purchase_price' => 60000,
                'sale_price'     => 85000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);

            $purchase = app(PurchaseService::class)->createPurchase([
                'supplier_id'    => $sup->id,
                'items'          => [['product_id' => $prod->id, 'quantity' => 4, 'unit_cost' => 60000]],
                'amount_paid'    => 200000,
                'payment_method' => 'cash',
            ], $admin);

            $sale = app(SaleService::class)->createSale([
                'client_id'      => $cli->id,
                'items'          => [['product_id' => $prod->id, 'quantity' => 2, 'discount' => 0]],
                'payment_method' => 'mtn_momo',
                'amount_paid'    => 170000,
            ], $admin);

            Expense::create([
                'user_id'        => $admin->id,
                'category'       => 'Internet',
                'amount'         => 15000,
                'payment_method' => 'cash',
                'expense_date'   => now()->toDateString(),
            ]);

            $movement = StockMovement::firstOrFail();

            return [$cli, $sup, $sale, $purchase, $movement];
        });

        // 1. Documents PDF : Facture vente A4, Ticket A5, Facture achat, Bon stock, Relevé client, Relevé fournisseur
        foreach ([
            route('sales.invoice', $sale),
            route('sales.receipt', $sale),
            route('purchases.invoice', $purchase),
            route('stock.voucher', $movement),
            route('clients.statement', $client),
            route('suppliers.statement', $supplier),
        ] as $pdfUrl) {
            $res = $this->actingAs($admin)->get($pdfUrl);
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
        }

        // 2. Tous les 8 types de rapports sur la vue HTML
        foreach (array_keys(ReportService::TYPES) as $type) {
            $this->actingAs($admin)
                ->get(route('reports.index', ['type' => $type, 'period' => 'month']))
                ->assertOk()
                ->assertSee(ReportService::TYPES[$type]);
        }

        // 3. Export PDF et Export Excel (.xlsx)
        $pdfReport = $this->actingAs($admin)->get(route('reports.export-pdf', ['type' => 'profits', 'period' => 'month']));
        $pdfReport->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfReport->headers->get('content-type'));

        $excelReport = $this->actingAs($admin)->get(route('reports.export-excel', ['type' => 'sales', 'period' => 'month']));
        $excelReport->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelReport->headers->get('content-type'));
    }
}
