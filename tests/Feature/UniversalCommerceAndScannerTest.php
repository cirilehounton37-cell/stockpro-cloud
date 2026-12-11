<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\BarcodeService;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UniversalCommerceAndScannerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $name = 'Boutique Test', string $email = 'admin@boutique.test'): array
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

    public function test_company_can_configure_business_sector_custom_units_and_seed_categories(): void
    {
        [$company, $admin] = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('settings.update'), [
                'company_name'           => 'Supermarché Soleil',
                'business_sector'        => 'alimentation',
                'currency'               => 'XOF',
                'default_stock_alert'    => 10,
                'items_per_page'         => 20,
                'units_list'             => 'pièce, carton, kg, L, sac',
                'sale_methods'           => ['comptoir', 'detail_gros'],
                'seed_sector_categories' => '1',
            ])
            ->assertRedirect(route('settings.edit'));

        $company->refresh();
        $this->assertSame('alimentation', $company->business_sector);
        $this->assertContains('carton', $company->settings['units'] ?? []);
        $this->assertContains('detail_gros', $company->settings['sale_methods'] ?? []);

        $this->assertTrue(
            TenantContext::runFor($company->id, fn () => Category::where('name', 'Boissons')->exists())
        );
    }

    public function test_barcode_service_validates_formats_and_preserves_leading_zeros(): void
    {
        $service = app(BarcodeService::class);

        $ean13 = $service->validateAndDetect('0012345678905', 'EAN13');
        $this->assertTrue($ean13['valid']);
        $this->assertSame('EAN13', $ean13['type']);

        $badEan13 = $service->validateAndDetect('0012345678901', 'EAN13');
        $this->assertFalse($badEan13['valid']);

        $ean8 = $service->validateAndDetect('96385074', 'EAN8');
        $this->assertTrue($ean8['valid']);

        $upca = $service->validateAndDetect('036000291452', 'UPCA');
        $this->assertTrue($upca['valid']);

        $code128 = $service->validateAndDetect('ITEM-2026-AB', 'CODE128');
        $this->assertTrue($code128['valid']);

        $code39 = $service->validateAndDetect('REF-123/A', 'CODE39');
        $this->assertTrue($code39['valid']);
    }

    public function test_product_scanner_api_lookup_generation_duplicates_and_labels_pdf(): void
    {
        [$companyA, $adminA] = $this->createAdmin('Alpha', 'a@boutique.test');
        [$companyB, $adminB] = $this->createAdmin('Beta', 'b@boutique.test');

        $catA = TenantContext::runFor($companyA->id, fn () => Category::create(['name' => 'Boissons', 'slug' => 'boissons']));

        // Génération de code-barres interne EAN-13
        $genResponse = $this->actingAs($adminA)->postJson(route('api.products.generate-barcode'));
        $genResponse->assertOk()->assertJsonStructure(['barcode', 'barcode_type', 'svg_data_uri']);
        $generatedCode = $genResponse->json('barcode');
        $this->assertMatchesRegularExpression('/^200\d{10}$/', $generatedCode);

        // Création produit avec zéros initiaux + unité secondaire + conversion
        $this->actingAs($adminA)
            ->post(route('products.store'), [
                'designation'          => 'Eau Minérale 1.5L',
                'brand'                => 'Possotomè',
                'reference'            => 'EAU-15',
                'barcode'              => '0012345678905',
                'barcode_type'         => 'AUTO',
                'category_id'          => $catA->id,
                'purchase_price'       => 250,
                'sale_price'           => 400,
                'stock_quantity'       => 48,
                'stock_alert'          => 12,
                'unit'                 => 'bouteille',
                'secondary_unit'       => 'pack',
                'unit_conversion_rate' => 6,
            ])
            ->assertRedirect(route('products.index'));

        $product = TenantContext::runFor($companyA->id, fn () => Product::where('barcode', '0012345678905')->firstOrFail());
        $this->assertSame('0012345678905', $product->barcode);
        $this->assertSame('EAN13', $product->barcode_type);
        $this->assertSame('pack', $product->secondary_unit);
        $this->assertSame(6, (int) $product->unit_conversion_rate);

        // Doublon code-barres bloqué dans la même entreprise
        $this->actingAs($adminA)
            ->post(route('products.store'), [
                'designation'    => 'Autre Produit',
                'barcode'        => '0012345678905',
                'category_id'    => $catA->id,
                'purchase_price' => 100,
                'sale_price'     => 200,
                'stock_quantity' => 5,
                'stock_alert'    => 1,
                'unit'           => 'pièce',
            ])
            ->assertSessionHasErrors(['barcode']);

        // Lookup API retourne le produit pour A, et ne le divulgue pas à B
        $this->actingAs($adminA)
            ->getJson(route('api.products.by-barcode', ['code' => '0012345678905']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('product.designation', 'Eau Minérale 1.5L')
            ->assertJsonPath('product.secondary_unit', 'pack')
            ->assertJsonPath('product.unit_conversion_rate', 6);

        $this->actingAs($adminB)
            ->getJson(route('api.products.by-barcode', ['code' => '0012345678905']))
            ->assertOk()
            ->assertJsonPath('found', false);

        // Impression d'étiquettes PDF multiples
        $pdfRes = $this->actingAs($adminA)->get(route('products.labels', ['product' => $product->id, 'count' => 6]));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }

    public function test_product_and_pos_views_expose_webcam_and_usb_bluetooth_scanner_ui(): void
    {
        [$company, $admin] = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee('Scanner avec la caméra')
            ->assertSee('Générer code interne')
            ->assertSee('Lecteur USB / Bluetooth actif');

        $this->actingAs($admin)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('USB / Bluetooth')
            ->assertSee('Scanner avec la caméra')
            ->assertSee('Scanner actif');

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('productsIndexScanner', false);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Scanner code-barres');
    }
}
