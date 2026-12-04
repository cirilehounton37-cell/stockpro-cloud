<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase4ProductsCategoriesStockTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyAdmin(): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Tech Store']);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Tech',
            'email'      => 'admin@techstore.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_categories_crud_search_show_and_protected_delete(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        // Création avec slug auto-généré
        $this->actingAs($admin)
            ->post(route('categories.store'), [
                'name'        => 'Téléphones & Tablettes',
                'slug'        => '',
                'description' => 'Smartphones neufs',
            ])
            ->assertRedirect(route('categories.index'));

        $category = TenantContext::runFor($company->id, fn () => Category::firstOrFail());
        $this->assertSame('telephones-tablettes', $category->slug);

        // Recherche et consultation des produits d'une catégorie
        $this->actingAs($admin)
            ->get(route('categories.index', ['q' => 'Tablettes']))
            ->assertOk()
            ->assertSee('Téléphones & Tablettes');

        $this->actingAs($admin)
            ->get(route('categories.show', $category))
            ->assertOk()
            ->assertSee('Téléphones & Tablettes');

        // Ajout d'un produit bloque la suppression directe
        TenantContext::runFor($company->id, function () use ($category) {
            Product::create([
                'designation'    => 'iPhone 15',
                'category_id'    => $category->id,
                'purchase_price' => 450000,
                'sale_price'     => 550000,
                'stock_quantity' => 4,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);
        });

        $this->actingAs($admin)
            ->delete(route('categories.destroy', $category))
            ->assertSessionHas('error');
    }

    public function test_products_crud_sort_filter_show_and_stock_valuation(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        [$cat, $sup] = TenantContext::runFor($company->id, function () {
            $c = Category::create(['name' => 'Informatique', 'slug' => 'informatique']);
            $s = Supplier::create(['name' => 'Grossiste Abidjan']);

            return [$c, $s];
        });

        // Création produit complet avec description et fournisseur
        $this->actingAs($admin)
            ->post(route('products.store'), [
                'designation'    => 'SSD NVMe 1To',
                'description'    => 'Disque rapide PCIe 4.0',
                'reference'      => 'SSD-1000',
                'barcode'        => '619000111222',
                'category_id'    => $cat->id,
                'supplier_id'    => $sup->id,
                'purchase_price' => 35000,
                'sale_price'     => 50000,
                'stock_quantity' => 10,
                'stock_alert'    => 3,
                'unit'           => 'pcs',
            ])
            ->assertRedirect(route('products.index'));

        $product = TenantContext::runFor($company->id, fn () => Product::firstOrFail());
        $this->assertSame('Disque rapide PCIe 4.0', $product->description);
        $this->assertSame($sup->id, $product->supplier_id);

        // Fiche produit sans cadre vide "Image"
        $this->actingAs($admin)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('SSD NVMe 1To')
            ->assertSee('Grossiste Abidjan')
            ->assertSee('350 000 FCFA')
            ->assertSee('500 000 FCFA');

        // Tri et filtre par fournisseur
        $this->actingAs($admin)
            ->get(route('products.index', ['supplier_id' => $sup->id, 'sort' => 'sale_price', 'dir' => 'desc']))
            ->assertOk()
            ->assertSee('SSD NVMe 1To');

        // Ajustement de stock + audit + valorisation
        $this->actingAs($admin)
            ->post(route('stock.adjust.store'), [
                'product_id'   => $product->id,
                'new_quantity' => 8,
                'reason'       => 'Inventaire physique',
            ])
            ->assertRedirect(route('stock.index'));

        $this->actingAs($admin)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('280 000 FCFA')
            ->assertSee('400 000 FCFA');

        $this->assertDatabaseHas('audit_logs', [
            'company_id' => $company->id,
            'action'     => 'stock.adjusted',
        ]);
    }
}
