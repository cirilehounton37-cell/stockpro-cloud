<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $name = 'Import Co', string $email = 'import@co.test'): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => $name]);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin',
            'email'      => $email,
            'password'   => Hash::make('Password123!'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, fn () => $admin->assignRole('admin'));

        return [$company, $admin];
    }

    private function makeXlsxUpload(array $rows, string $filename): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($rows as $rowIndex => $rowValues) {
            foreach ($rowValues as $colIndex => $val) {
                $sheet->setCellValue([$colIndex + 1, $rowIndex + 1], $val);
            }
        }

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('xlsx_', true) . '_' . $filename;
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_import_page_and_excel_templates_download(): void
    {
        [$company, $admin] = $this->createAdmin();

        $this->actingAs($admin)->get(route('imports.index'))->assertOk()->assertSee('Importer vos Clients');
        $this->actingAs($admin)->get(route('imports.templates.clients'))->assertOk();
        $this->actingAs($admin)->get(route('imports.templates.sales'))->assertOk();
    }

    public function test_clients_excel_import_creates_deduplicates_and_isolates_by_company(): void
    {
        [$companyA, $adminA] = $this->createAdmin('Alpha', 'a@co.test');
        [$companyB, $adminB] = $this->createAdmin('Beta', 'b@co.test');

        $upload = $this->makeXlsxUpload([
            ['nom', 'telephone', 'email', 'adresse'],
            ['Société Dossou', '97001122', 'dossou@test.bj', 'Cotonou'],
            ['Boutique Mensah', '96112233', '', 'Porto-Novo'],
            ['Société Dossou', '97001122', '', ''], // doublon dans le même fichier
        ], 'clients.xlsx');

        $this->actingAs($adminA)
            ->post(route('imports.clients'), ['file' => $upload])
            ->assertRedirect(route('imports.index'))
            ->assertSessionHas('success');

        $this->actingAs($adminA)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Société Dossou')
            ->assertSee('Boutique Mensah');

        // Invisible pour l'entreprise B
        $this->actingAs($adminB)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertDontSee('Société Dossou');

        $this->assertSame(
            2,
            TenantContext::runFor($companyA->id, fn () => Client::count())
        );
    }

    public function test_sales_excel_import_groups_invoices_tracks_credit_and_respects_stock_option(): void
    {
        [$company, $admin] = $this->createAdmin();

        $existingProduct = TenantContext::runFor($company->id, function () {
            $cat = Category::create(['name' => 'Alimentaire', 'slug' => 'alimentaire']);
            return Product::create([
                'category_id'    => $cat->id,
                'designation'    => 'Riz 25kg',
                'reference'      => 'RIZ-25',
                'purchase_price' => 12000,
                'sale_price'     => 15000,
                'stock_quantity' => 50,
                'stock_alert'    => 5,
                'unit'           => 'sac',
            ]);
        });

        // 1. Import historique (deduct_stock = 0) avec 2 lignes sur la même facture IMP-001 et 1 vente crédit IMP-002
        $upload = $this->makeXlsxUpload([
            ['date', 'numero_facture', 'client', 'telephone_client', 'produit', 'quantite', 'prix_unitaire', 'remise', 'montant_total', 'montant_paye', 'mode_paiement'],
            ['15/11/2026', 'IMP-001', 'Client Fidèle', '97556677', 'Riz 25kg', 2, 15000, 0, 30000, 30000, 'Espèces'],
            ['15/11/2026', 'IMP-001', 'Client Fidèle', '97556677', 'Huile 5L', 1, 7000, 0, 7000, 30000, 'Espèces'],
            ['20/11/2026', 'IMP-002', 'Client Crédit', '96443322', 'Riz 25kg', 1, 15000, 1000, 14000, 5000, 'Mobile Money'],
        ], 'ventes.xlsx');

        $this->actingAs($admin)
            ->post(route('imports.sales'), [
                'file'                    => $upload,
                'create_missing_products' => '1',
                'deduct_stock'            => '0',
            ])
            ->assertRedirect(route('imports.index'))
            ->assertSessionHas('success');

        $existingProduct->refresh();
        $this->assertSame(50, (int) $existingProduct->stock_quantity); // historique : stock inchangé

        $sales = TenantContext::runFor($company->id, fn () => Sale::with('items', 'client')->orderBy('invoice_number')->get());
        $this->assertCount(2, $sales);

        $imp1 = $sales->firstWhere('invoice_number', 'IMP-001');
        $this->assertSame(37000, $imp1->total_amount);
        $this->assertSame(30000, $imp1->amount_paid);
        $this->assertSame(7000, $imp1->balance_due);
        $this->assertCount(2, $imp1->items);
        $this->assertSame('2026-11-15', $imp1->created_at->toDateString());

        $imp2 = $sales->firstWhere('invoice_number', 'IMP-002');
        $this->assertSame(14000, $imp2->total_amount);
        $this->assertSame(5000, $imp2->amount_paid);
        $this->assertSame(9000, $imp2->balance_due);

        // Visible dans les vues Ventes et Dettes
        $this->actingAs($admin)->get(route('sales.index'))->assertOk()->assertSee('IMP-001')->assertSee('IMP-002');
        $this->actingAs($admin)->get(route('debts.index'))->assertOk()->assertSee('Client Crédit');
    }
}
