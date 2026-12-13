<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AllSideDrawersTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyAdmin(): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Boutique Multi-Drawers']);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Drawers',
            'email'      => 'all-drawers@stockpro.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_edit_product_drawer_renders_and_updates_product(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        [$cat, $product] = TenantContext::runFor($company->id, function () use ($company) {
            $cat = Category::create(['company_id' => $company->id, 'name' => 'Matériel', 'slug' => 'materiel']);
            $p = Product::create([
                'company_id'     => $company->id,
                'category_id'    => $cat->id,
                'designation'    => 'Ancien Nom',
                'purchase_price' => 10000,
                'sale_price'     => 15000,
                'stock_quantity' => 5,
                'stock_alert'    => 1,
                'unit'           => 'pièce',
            ]);

            return [$cat, $p];
        });

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Modifier un produit')
            ->assertSee('open-product-edit', false);

        $this->actingAs($admin)
            ->put(route('products.update', $product), [
                '_drawer'         => 'product_edit',
                '_edit_return_to' => 'index',
                'designation'     => 'Nouveau Nom Modifié',
                'category_id'     => $cat->id,
                'subcategory'     => 'Imprimantes',
                'brand'           => 'Canon',
                'purchase_price'  => 12000,
                'sale_price'      => 18000,
                'promo_price'     => 17000,
                'stock_quantity'  => 9,
                'stock_alert'     => 2,
                'unit'            => 'pièce',
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame('Nouveau Nom Modifié', $product->designation);
        $this->assertSame('Imprimantes', $product->subcategory);
        $this->assertSame('Canon', $product->brand);
        $this->assertSame(17000, (int) $product->promo_price);
        $this->assertSame(9, (int) $product->stock_quantity);
    }

    public function test_client_and_supplier_drawers_render_and_persist_city_and_notes(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        $this->actingAs($admin)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Ajouter un client')
            ->assertSee('Ville ou localité')
            ->assertSee('Informations complémentaires');

        $this->actingAs($admin)
            ->post(route('clients.store'), [
                '_drawer' => 'client_create',
                'name'    => 'Awa Traoré',
                'phone'   => '97001122',
                'email'   => 'awa@client.test',
                'address' => 'Haie Vive',
                'city'    => 'Cotonou',
                'notes'   => 'Client VIP comptant',
            ])
            ->assertRedirect(route('clients.index'));

        $client = TenantContext::runFor($company->id, fn () => Client::where('name', 'Awa Traoré')->firstOrFail());
        $this->assertSame('Cotonou', $client->city);
        $this->assertSame('Client VIP comptant', $client->notes);

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Ajouter un fournisseur')
            ->assertSee("Nom de l'entreprise", false)
            ->assertSee('Ville ou localité');

        $this->actingAs($admin)
            ->post(route('suppliers.store'), [
                '_drawer'      => 'supplier_create',
                'company_name' => 'Tech Import SARL',
                'name'         => 'Koffi Mensah',
                'phone'        => '96003344',
                'email'        => 'contact@techimport.test',
                'address'      => 'Zone Industrielle',
                'city'         => 'Lomé',
                'notes'        => 'Livraison sous 48h',
            ])
            ->assertRedirect(route('suppliers.index'));

        $supplier = TenantContext::runFor($company->id, fn () => Supplier::where('company_name', 'Tech Import SARL')->firstOrFail());
        $this->assertSame('Lomé', $supplier->city);
        $this->assertSame('Livraison sous 48h', $supplier->notes);
    }

    public function test_purchase_drawer_updates_stock_discount_and_supplier_debt(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        [$supplier, $product] = TenantContext::runFor($company->id, function () use ($company) {
            $cat = Category::create(['company_id' => $company->id, 'name' => 'Stock', 'slug' => 'stock']);
            $sup = Supplier::create(['company_id' => $company->id, 'name' => 'Fournisseur Test']);
            $prod = Product::create([
                'company_id'     => $company->id,
                'category_id'    => $cat->id,
                'designation'    => 'Clavier USB',
                'purchase_price' => 2500,
                'sale_price'     => 4000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pièce',
            ]);

            return [$sup, $prod];
        });

        $this->actingAs($admin)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('Enregistrer un achat')
            ->assertSee('Remise éventuelle');

        // 10 * 2500 = 25000 - remise 2000 = 23000 net ; payé 13000 => reste 10000
        $this->actingAs($admin)
            ->post(route('purchases.store'), [
                '_drawer'        => 'purchase_create',
                'supplier_id'    => $supplier->id,
                'purchase_date'  => '2026-12-13',
                'invoice_number' => 'BL-2026-99',
                'discount'       => 2000,
                'payment_method' => 'cash',
                'amount_paid'    => 13000,
                'notes'          => 'Colis vérifié',
                'items'          => [
                    ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 2500],
                ],
            ])
            ->assertRedirect(route('purchases.index'));

        $product->refresh();
        $this->assertSame(15, (int) $product->stock_quantity);

        $purchase = TenantContext::runFor($company->id, fn () => Purchase::where('invoice_number', 'BL-2026-99')->firstOrFail());
        $this->assertSame(23000, (int) $purchase->total_amount);
        $this->assertSame(2000, (int) $purchase->discount);
        $this->assertSame(13000, (int) $purchase->amount_paid);
        $this->assertSame(10000, (int) $purchase->balance_due);
        $this->assertSame('Colis vérifié', $purchase->notes);
    }

    public function test_sale_and_invoice_drawers_create_sale_and_render_pdf(): void
    {
        [$company, $admin] = $this->createCompanyAdmin();

        [$client, $product] = TenantContext::runFor($company->id, function () use ($company) {
            $cat = Category::create(['company_id' => $company->id, 'name' => 'Ventes', 'slug' => 'ventes']);
            $cli = Client::create(['company_id' => $company->id, 'name' => 'Client Facture']);
            $prod = Product::create([
                'company_id'     => $company->id,
                'category_id'    => $cat->id,
                'designation'    => 'Souris Sans Fil',
                'purchase_price' => 3000,
                'sale_price'     => 5000,
                'stock_quantity' => 10,
                'stock_alert'    => 2,
                'unit'           => 'pièce',
            ]);

            return [$cli, $prod];
        });

        $this->actingAs($admin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Nouvelle vente')
            ->assertSee('Aperçu de la facture')
            ->assertSee('Valider la vente');

        $this->actingAs($admin)
            ->post(route('sales.store'), [
                '_drawer'         => 'sale_create',
                'client_id'       => $client->id,
                'payment_method'  => 'cash',
                'global_discount' => 1000,
                'amount_paid'     => 9000,
                'amount_tendered' => 10000,
                'items'           => [
                    ['product_id' => $product->id, 'quantity' => 2, 'discount' => 0],
                ],
            ])
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('created_sale_id');

        $sale = TenantContext::runFor($company->id, fn () => Sale::firstOrFail());
        $this->assertSame(9000, (int) $sale->total_amount);
        $this->assertSame(8, (int) $product->fresh()->stock_quantity);

        // La page index expose le bouton Facture pour cette vente + la facture PDF fonctionne
        $this->actingAs($admin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($sale->invoice_number)
            ->assertSee('Facture');

        $pdf = $this->actingAs($admin)->get(route('sales.invoice', $sale));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
