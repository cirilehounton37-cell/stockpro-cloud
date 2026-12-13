<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStore;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCreateDrawerTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyAdmin(): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Boutique Drawer']);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Drawer',
            'email'      => 'drawer@stockpro.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_products_index_renders_reference_drawer_with_dependent_subcategories_brands_and_scanner_buttons(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        TenantContext::runFor($company->id, function () use ($company) {
            $cat = Category::create([
                'company_id' => $company->id,
                'name'       => 'Informatique',
                'slug'       => 'informatique',
            ]);

            Product::create([
                'company_id'     => $company->id,
                'category_id'    => $cat->id,
                'subcategory'    => 'PC Portables',
                'brand'          => 'HP',
                'designation'    => 'HP Pavilion 15',
                'purchase_price' => 200000,
                'sale_price'     => 250000,
                'stock_quantity' => 3,
                'stock_alert'    => 1,
                'unit'           => 'pièce',
            ]);
        });

        $response = $this->actingAs($admin)->get(route('products.index'));

        $response->assertOk()
            ->assertSee('lg:w-[44vw]', false)
            ->assertSee('rounded-full', false)
            ->assertSee('Ajouter un produit')
            ->assertSee('Remplissez le formulaire pour ajouter un nouveau produit')
            ->assertSee('Informations générales')
            ->assertSee('Identification et scanner')
            ->assertSee('Prix et commercialisation')
            ->assertSee('Scanner webcam')
            ->assertSee('Scanner USB')
            ->assertSee('Scanner Bluetooth')
            ->assertSee('Générer un code')
            ->assertSee('Taux de marge')
            ->assertSee('PC Portables')
            ->assertSee('HP')
            ->assertSee('STOCKPRO')
            ->assertSee('Vente');
    }

    public function test_barcode_generation_and_lookup_endpoints_work_for_drawer_scanner(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        $cat = TenantContext::runFor($company->id, fn () => Category::create([
            'company_id' => $company->id,
            'name'       => 'Téléphonie',
            'slug'       => 'telephonie',
        ]));

        $gen = $this->actingAs($admin)->postJson(route('api.products.generate-barcode'));
        $gen->assertOk()
            ->assertJsonStructure(['barcode', 'barcode_type']);
        $code = (string) $gen->json('barcode');
        $this->assertSame(13, strlen($code));

        $lookupMissing = $this->actingAs($admin)->getJson(route('api.products.by-barcode', ['code' => $code]));
        $lookupMissing->assertOk()->assertJsonPath('found', false);

        TenantContext::runFor($company->id, fn () => Product::create([
            'company_id'     => $company->id,
            'category_id'    => $cat->id,
            'designation'    => 'Samsung A55',
            'barcode'        => $code,
            'barcode_type'   => 'EAN13',
            'purchase_price' => 180000,
            'sale_price'     => 225000,
            'stock_quantity' => 4,
            'stock_alert'    => 1,
            'unit'           => 'pièce',
        ]));

        $lookupFound = $this->actingAs($admin)->getJson(route('api.products.by-barcode', ['code' => $code]));
        $lookupFound->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('product.designation', 'Samsung A55');
    }

    public function test_product_created_from_side_drawer_persists_all_fields_distinct_dates_photo_and_store(): void
    {
        Storage::fake('public');

        [$company, $admin] = $this->createCompanyAdmin();

        [$category, $supplier, $store] = TenantContext::runFor($company->id, function () use ($company) {
            $cat = Category::create([
                'company_id' => $company->id,
                'name'       => 'Informatique',
                'slug'       => 'informatique',
            ]);
            $sup = Supplier::create([
                'company_id' => $company->id,
                'name'       => 'Grossiste IT',
            ]);
            $st = Store::create([
                'company_id' => $company->id,
                'name'       => 'Magasin Central',
                'is_default' => true,
                'is_active'  => true,
            ]);

            return [$cat, $sup, $st];
        });

        $photo = UploadedFile::fake()->image('pc.jpg', 200, 200);

        $response = $this->actingAs($admin)
            ->from(route('products.index'))
            ->post(route('products.store'), [
                '_drawer'         => 'product_create',
                'designation'     => 'Ordinateur HP EliteBook 840',
                'category_id'     => $category->id,
                'subcategory'     => 'PC Portables',
                'brand'           => 'HP',
                'reference'       => 'HP-840-G8',
                'supplier_id'     => $supplier->id,
                'store_id'        => $store->id,
                'description'     => 'Core i5 16Go RAM 512Go SSD',
                'barcode'         => '012345678905',
                'barcode_type'    => 'UPCA',
                'purchase_price'  => 250000,
                'sale_price'      => 325000,
                'promo_price'     => 310000,
                'stock_quantity'  => 8,
                'stock_alert'     => 2,
                'unit'            => 'pièce',
                'purchase_date'   => '2026-12-10',
                'expiry_date'     => null,
                'warranty_months' => 12,
                'photo'           => $photo,
            ]);

        $response->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $product = TenantContext::runFor($company->id, fn () => Product::where('reference', 'HP-840-G8')->firstOrFail());

        $this->assertSame('Ordinateur HP EliteBook 840', $product->designation);
        $this->assertSame('PC Portables', $product->subcategory);
        $this->assertSame('HP', $product->brand);
        $this->assertSame('012345678905', $product->barcode);
        $this->assertSame(250000, (int) $product->purchase_price);
        $this->assertSame(325000, (int) $product->sale_price);
        $this->assertSame(310000, (int) $product->promo_price);
        $this->assertSame(8, (int) $product->stock_quantity);
        $this->assertSame($store->id, (int) $product->store_id);
        $this->assertSame('2026-12-10', $product->purchase_date?->format('Y-m-d'));
        $this->assertNull($product->expiry_date);
        $this->assertSame(12, (int) $product->warranty_months);
        $this->assertNotNull($product->photo_path);
        Storage::disk('public')->assertExists($product->photo_path);

        $storeStock = TenantContext::runFor($company->id, fn () => ProductStore::where('product_id', $product->id)->where('store_id', $store->id)->first());
        $this->assertNotNull($storeStock);
        $this->assertSame(8, (int) $storeStock->quantity);
    }

    public function test_drawer_validation_error_preserves_old_inputs_and_reopens_drawer(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        $category = TenantContext::runFor($company->id, fn () => Category::create([
            'company_id' => $company->id,
            'name'       => 'Divers',
            'slug'       => 'divers',
        ]));

        $response = $this->actingAs($admin)
            ->from(route('products.index'))
            ->followingRedirects()
            ->post(route('products.store'), [
                '_drawer'        => 'product_create',
                'designation'    => '',
                'category_id'    => $category->id,
                'subcategory'    => 'Accessoires',
                'purchase_price' => 1000,
                'sale_price'     => 1500,
                'stock_quantity' => 5,
                'stock_alert'    => 1,
                'unit'           => 'pièce',
            ]);

        $response->assertOk()
            ->assertSee('Accessoires')
            ->assertSee('Vérifiez les champs ci-dessous');
    }
}
