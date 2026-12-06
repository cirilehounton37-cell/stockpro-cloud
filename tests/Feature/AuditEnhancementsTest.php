<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AuditEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Audit Corp']);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Audit',
            'email'      => 'admin@audit.test',
            'password'   => Hash::make('Password123!'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, fn () => $admin->assignRole('admin'));

        return [$company, $admin];
    }

    public function test_dashboard_shows_weekly_annual_revenue_supplier_debt_and_overdue_alert(): void
    {
        [$company, $admin] = $this->createAdmin();

        TenantContext::runFor($company->id, function () use ($admin) {
            $client = Client::create(['name' => 'Client Retard']);
            Sale::create([
                'invoice_number' => 'FAC-RET-001',
                'status'         => 'completed',
                'total_amount'   => 50000,
                'amount_paid'    => 10000,
                'balance_due'    => 40000,
                'due_date'       => now()->subDays(3)->toDateString(),
                'client_id'      => $client->id,
                'user_id'        => $admin->id,
            ]);
        });

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('CA du jour / Semaine')
            ->assertSee('CA du mois / Année', false)
            ->assertSee('Dettes fournisseurs')
            ->assertSee('1 en retard');
    }

    public function test_product_brand_export_and_import_excel_work(): void
    {
        [$company, $admin] = $this->createAdmin();

        $cat = TenantContext::runFor($company->id, fn () => Category::create(['name' => 'Info', 'slug' => 'info']));

        $this->actingAs($admin)
            ->post(route('products.store'), [
                'designation'    => 'Imprimante Laser',
                'brand'          => 'HP',
                'reference'      => 'HP-100',
                'category_id'    => $cat->id,
                'purchase_price' => 80000,
                'sale_price'     => 110000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ])
            ->assertRedirect(route('products.index'));

        $this->actingAs($admin)->get(route('products.export-excel'))->assertOk();
        $this->actingAs($admin)->get(route('imports.templates.products'))->assertOk();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $rows = [
            ['designation', 'marque', 'categorie', 'reference', 'code_barres', 'prix_achat', 'prix_vente', 'stock', 'seuil_alerte', 'unite'],
            ['Clavier Sans Fil', 'Logitech', 'Périphériques', 'LOG-K1', '999888777', 9000, 14000, 12, 3, 'pcs'],
        ];
        foreach ($rows as $rIdx => $rVals) {
            foreach ($rVals as $cIdx => $val) {
                $sheet->setCellValue([$cIdx + 1, $rIdx + 1], $val);
            }
        }
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('prod_', true) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $upload = new UploadedFile($path, 'produits.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($admin)
            ->post(route('imports.products'), ['file' => $upload])
            ->assertRedirect(route('imports.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'company_id'  => $company->id,
            'designation' => 'Clavier Sans Fil',
            'brand'       => 'Logitech',
        ]);
    }

    public function test_purchase_order_reception_workflow_and_receipt_pdf(): void
    {
        [$company, $admin] = $this->createAdmin();

        [$supplier, $product] = TenantContext::runFor($company->id, function () {
            $cat = Category::create(['name' => 'Général', 'slug' => 'general']);
            $sup = Supplier::create(['name' => 'Fournisseur Test']);
            $prod = Product::create([
                'category_id'    => $cat->id,
                'designation'    => 'Carton Papier A4',
                'reference'      => 'PAP-A4',
                'purchase_price' => 15000,
                'sale_price'     => 20000,
                'stock_quantity' => 10,
                'stock_alert'    => 2,
                'unit'           => 'carton',
            ]);
            return [$sup, $prod];
        });

        // 1. Créer un bon de commande (sans entrée en stock)
        $this->actingAs($admin)
            ->post(route('purchases.store'), [
                'supplier_id'    => $supplier->id,
                'amount_paid'    => 0,
                'payment_method' => 'cash',
                'order_only'     => '1',
                'items'          => [
                    ['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 14000],
                ],
            ])
            ->assertRedirect();

        $purchase = TenantContext::runFor($company->id, fn () => Purchase::firstOrFail());
        $this->assertSame('ordered', $purchase->status);
        $this->assertSame(10, (int) $product->fresh()->stock_quantity);

        // 2. Réceptionner la marchandise
        $this->actingAs($admin)
            ->post(route('purchases.receive', $purchase))
            ->assertRedirect(route('purchases.show', $purchase));

        $this->assertSame('received', $purchase->fresh()->status);
        $this->assertSame(15, (int) $product->fresh()->stock_quantity);

        // 3. Bon de réception PDF
        $this->actingAs($admin)->get(route('purchases.receipt', $purchase))->assertOk();
    }

    public function test_expense_attachment_and_json_backup_restore(): void
    {
        Storage::fake('public');
        [$company, $admin] = $this->createAdmin();

        $pdf = UploadedFile::fake()->create('recu.pdf', 50, 'application/pdf');
        $this->actingAs($admin)
            ->post(route('expenses.store'), [
                'category'       => 'Électricité',
                'amount'         => 25000,
                'payment_method' => 'cash',
                'expense_date'   => now()->toDateString(),
                'attachment'     => $pdf,
            ])
            ->assertRedirect(route('expenses.index'));

        $expense = TenantContext::runFor($company->id, fn () => Expense::firstOrFail());
        $this->assertNotNull($expense->attachment_path);
        Storage::disk('public')->assertExists($expense->attachment_path);

        // Sauvegarde + Restauration JSON
        TenantContext::runFor($company->id, fn () => Client::create(['name' => 'Client Sauvegardé', 'phone' => '97112233']));
        $backupJson = $this->actingAs($admin)->get(route('settings.backup'))->streamedContent();

        TenantContext::runFor($company->id, fn () => Client::query()->delete());
        $this->assertSame(0, TenantContext::runFor($company->id, fn () => Client::count()));

        $backupFile = UploadedFile::fake()->createWithContent('backup.json', $backupJson);
        $this->actingAs($admin)
            ->post(route('settings.restore'), ['backup_file' => $backupFile])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('success');

        $this->assertSame(1, TenantContext::runFor($company->id, fn () => Client::count()));
    }
}
