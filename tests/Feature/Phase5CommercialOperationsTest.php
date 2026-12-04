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
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase5CommercialOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function setupCompany(): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => 'Commerce Pro']);
        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Gérant Commerce',
            'email'      => 'admin@commerce.test',
            'password'   => Hash::make('password123'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        return [$company, $admin];
    }

    public function test_sale_with_global_discount_change_due_idempotency_and_cancellation(): void
    {
        [$company, $admin] = $this->setupCompany();

        $product = TenantContext::runFor($company->id, function () {
            $cat = Category::create(['name' => 'Téléphonie', 'slug' => 'telephonie']);

            return Product::create([
                'designation'    => 'Chargeur USB-C 25W',
                'category_id'    => $cat->id,
                'purchase_price' => 4000,
                'sale_price'     => 7500,
                'stock_quantity' => 10,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);
        });

        $idemKey = (string) Str::uuid();

        // Vente de 2 unités = 15 000 F, remise ligne 500 F, remise globale 1 500 F => net 13 000 F.
        // Client donne 15 000 F => encaissé 13 000 F, monnaie rendue 2 000 F.
        $this->actingAs($admin)
            ->post(route('sales.store'), [
                'idempotency_key' => $idemKey,
                'items'           => [['product_id' => $product->id, 'quantity' => 2, 'discount' => 500]],
                'global_discount' => 1500,
                'payment_method'  => 'cash',
                'amount_tendered' => 15000,
                'amount_paid'     => 13000,
            ])
            ->assertRedirect();

        $sale = TenantContext::runFor($company->id, fn () => Sale::firstOrFail());
        $this->assertSame(13000, $sale->total_amount);
        $this->assertSame(1500, $sale->global_discount);
        $this->assertSame(13000, $sale->amount_paid);
        $this->assertSame(15000, $sale->amount_tendered);
        $this->assertSame(2000, $sale->change_due);
        $this->assertSame(0, $sale->balance_due);

        $product->refresh();
        $this->assertSame(8, $product->stock_quantity);

        // Protection anti-double soumission avec la même idempotency_key
        $this->actingAs($admin)
            ->post(route('sales.store'), [
                'idempotency_key' => $idemKey,
                'items'           => [['product_id' => $product->id, 'quantity' => 1, 'discount' => 0]],
                'payment_method'  => 'cash',
                'amount_paid'     => 7500,
            ])
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, TenantContext::runFor($company->id, fn () => Sale::count()));

        // Annulation contrôlée remet le stock à 10
        $this->actingAs($admin)
            ->post(route('sales.cancel', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $product->refresh();
        $this->assertSame(10, $product->stock_quantity);
    }

    public function test_purchase_supplier_profile_partial_payments_and_client_debt_collection(): void
    {
        [$company, $admin] = $this->setupCompany();

        $product = TenantContext::runFor($company->id, function () {
            $cat = Category::create(['name' => 'Réseau', 'slug' => 'reseau']);

            return Product::create([
                'designation'    => 'Routeur 4G',
                'category_id'    => $cat->id,
                'purchase_price' => 20000,
                'sale_price'     => 30000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pcs',
            ]);
        });

        // Création fournisseur avec entreprise & email
        $this->actingAs($admin)
            ->post(route('suppliers.store'), [
                'name'         => 'Moussa K.',
                'company_name' => 'West Africa Tech',
                'phone'        => '+229 90 11 22 33',
                'email'        => 'contact@watech.bj',
                'address'      => 'Cotonou',
            ])
            ->assertRedirect();

        $supplier = TenantContext::runFor($company->id, fn () => Supplier::firstOrFail());

        // Achat à crédit partiel (10 unités à 22 000 F = 220 000 F, payé 100 000 F via MTN MoMo)
        $this->actingAs($admin)
            ->post(route('purchases.store'), [
                'supplier_id'    => $supplier->id,
                'items'          => [['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 22000]],
                'amount_paid'    => 100000,
                'payment_method' => 'mtn_momo',
                'due_date'       => now()->addDays(15)->toDateString(),
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame(15, $product->stock_quantity);
        $this->assertSame(22000, (int) $product->purchase_price);

        $purchase = TenantContext::runFor($company->id, fn () => Purchase::firstOrFail());
        $this->assertSame(120000, $purchase->balance_due);

        // Fiche fournisseur affiche total achats, payé, reste à payer + protection suppression
        $this->actingAs($admin)
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('West Africa Tech')
            ->assertSee('220 000 FCFA')
            ->assertSee('120 000 FCFA');

        $this->actingAs($admin)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertSessionHas('error');

        // Création client avec email et vente à crédit partiel
        $this->actingAs($admin)
            ->post(route('clients.store'), [
                'name'    => 'Koffi Mensah',
                'phone'   => '+229 96 44 55 66',
                'email'   => 'koffi@example.bj',
                'address' => 'Porto-Novo',
            ])
            ->assertRedirect();

        $client = TenantContext::runFor($company->id, fn () => Client::firstOrFail());

        $this->actingAs($admin)
            ->post(route('sales.store'), [
                'client_id'      => $client->id,
                'items'          => [['product_id' => $product->id, 'quantity' => 2, 'discount' => 0]],
                'payment_method' => 'credit',
                'amount_paid'    => 20000,
                'due_date'       => now()->addDays(7)->toDateString(),
            ])
            ->assertRedirect();

        // Encaissement partiel via Celtiis (25 000 F sur 40 000 F dus -> reste 15 000 F)
        $this->actingAs($admin)
            ->post(route('clients.pay', $client), [
                'amount' => 25000,
                'method' => 'celtiis',
            ])
            ->assertRedirect(route('clients.show', $client));

        $this->actingAs($admin)
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('koffi@example.bj')
            ->assertSee('15 000 FCFA');
    }
}
