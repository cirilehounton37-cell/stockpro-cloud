<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Client;
use App\Models\CustomerOrder;
use App\Models\Expense;
use App\Models\InventorySession;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductSerial;
use App\Models\Promotion;
use App\Models\Purchase;
use App\Models\Quote;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\StockLoss;
use App\Models\StockTransfer;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\BackupService;
use App\Services\BarcodeService;
use App\Services\CompanyProvisioningService;
use App\Services\FinanceService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MissingFeaturesAuditCompletionTest extends TestCase
{
    use RefreshDatabase;

    private function setupTenant(): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany([
            'name'            => 'Audit Complet SARL',
            'business_sector' => 'informatique',
        ]);

        $admin = User::create([
            'company_id' => $company->id,
            'name'       => 'Admin Audit',
            'email'      => 'admin@audit-complet.test',
            'password'   => Hash::make('Password123!'),
            'is_active'  => true,
        ]);

        TenantContext::runFor($company->id, function () use ($admin) {
            $admin->assignRole('admin');
        });

        [$category, $supplier, $client, $product] = TenantContext::runFor($company->id, function () {
            $cat = Category::create(['name' => 'Smartphones', 'slug' => 'smartphones']);
            $sup = Supplier::create(['name' => 'Grossiste Tech', 'phone' => '97000001']);
            $cli = Client::create(['name' => 'Client Fidèle', 'phone' => '96000001']);
            $prod = Product::create([
                'category_id'          => $cat->id,
                'supplier_id'          => $sup->id,
                'designation'          => 'Smartphone Pro X',
                'reference'            => 'SPX-01',
                'barcode'              => 'SPX-QR-001',
                'barcode_type'         => 'QR',
                'purchase_price'       => 80000,
                'sale_price'           => 100000,
                'stock_quantity'       => 20,
                'stock_alert'          => 5,
                'unit'                 => 'pièce',
                'secondary_unit'       => 'carton',
                'unit_conversion_rate' => 10,
                'warranty_months'      => 12,
            ]);

            return [$cat, $sup, $cli, $prod];
        });

        return compact('company', 'admin', 'category', 'supplier', 'client', 'product');
    }

    public function test_priority1_ordered_purchase_cancel_qr_labels_and_full_backup_restore(): void
    {
        $t = $this->setupTenant();

        // 1. Créer bon de commande non réceptionné puis annuler : le stock doit rester 20
        $this->actingAs($t['admin'])->post(route('purchases.store'), [
            'supplier_id'    => $t['supplier']->id,
            'payment_method' => 'cash',
            'amount_paid'    => 0,
            'order_only'     => 1,
            'items'          => [['product_id' => $t['product']->id, 'quantity' => 50, 'unit_cost' => 75000]],
        ])->assertRedirect();

        $purchase = TenantContext::runFor($t['company']->id, fn () => Purchase::firstOrFail());
        $this->assertSame('ordered', $purchase->status);

        $this->actingAs($t['admin'])->post(route('purchases.cancel', $purchase))->assertRedirect();
        $this->assertSame(20, $t['product']->fresh()->stock_quantity);

        // 2. QR SVG réel + étiquettes thermiques & batch
        $qrUri = app(BarcodeService::class)->renderSvgDataUri('SPX-QR-001', 'QR');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrUri);

        $this->actingAs($t['admin'])->get(route('products.labels', [$t['product'], 'format' => 'thermal', 'count' => 2]))->assertOk();
        $this->actingAs($t['admin'])->get(route('products.labels.batch', ['product_ids' => (string) $t['product']->id, 'count' => 2]))->assertOk();

        // 3. Sauvegarde et restauration complète sur une entreprise vierge
        $payload = app(BackupService::class)->exportPayload($t['company']);
        $targetCompany = app(CompanyProvisioningService::class)->createCompany(['name' => 'Restore Target']);
        $targetAdmin = User::create([
            'company_id' => $targetCompany->id,
            'name'       => 'Admin Target',
            'email'      => 'target@audit.test',
            'password'   => Hash::make('Password123!'),
            'is_active'  => true,
        ]);

        $counts = app(BackupService::class)->restorePayload($targetCompany, $payload, $targetAdmin->id);
        $this->assertSame(1, $counts['products']);
        $this->assertSame(1, $counts['purchases']);

        $restoredProd = TenantContext::runFor($targetCompany->id, fn () => Product::where('reference', 'SPX-01')->first());
        $this->assertNotNull($restoredProd);
        $this->assertSame('QR', $restoredProd->barcode_type);
        $this->assertSame('carton', $restoredProd->secondary_unit);
        $this->assertSame(10, $restoredProd->unit_conversion_rate);
    }

    public function test_priority2_cash_session_inventory_losses_and_returns(): void
    {
        $t = $this->setupTenant();

        // 1. Ouvrir caisse avec fond 10 000 F
        $this->actingAs($t['admin'])->post(route('cash.open'), ['opening_amount' => 10000])->assertRedirect();
        $session = TenantContext::runFor($t['company']->id, fn () => CashSession::where('status', 'open')->firstOrFail());

        // 2. Vente de 3 produits = 300 000 F payés en espèces
        $this->actingAs($t['admin'])->post(route('sales.store'), [
            'client_id'      => $t['client']->id,
            'payment_method' => 'cash',
            'amount_paid'    => 300000,
            'items'          => [['product_id' => $t['product']->id, 'quantity' => 3, 'discount' => 0]],
        ])->assertRedirect();

        $sale = TenantContext::runFor($t['company']->id, fn () => Sale::firstOrFail());
        $this->assertSame($session->id, $sale->cash_session_id);
        $this->assertSame(17, $t['product']->fresh()->stock_quantity);

        // 3. Retour partiel de 1 unité (remboursement 100 000 F en espèces + remise en stock -> 18)
        $saleItem = TenantContext::runFor($t['company']->id, fn () => $sale->items()->firstOrFail());
        $this->actingAs($t['admin'])->post(route('sales.returns.store', $sale), [
            'items'         => [$saleItem->id => 1],
            'refund_method' => 'cash',
            'restock_items' => 1,
            'reason'        => 'Écran rayé',
        ])->assertRedirect();

        $saleReturn = TenantContext::runFor($t['company']->id, fn () => SaleReturn::firstOrFail());
        $this->assertSame(100000, $saleReturn->refund_amount);
        $this->assertSame(18, $t['product']->fresh()->stock_quantity);
        $this->actingAs($t['admin'])->get(route('sales.returns.pdf', $saleReturn))->assertOk();

        // 4. Clôture caisse : attendu = 10 000 + 300 000 - 100 000 = 210 000 F ; compté 205 000 F => écart -5 000 F
        $this->actingAs($t['admin'])->post(route('cash.close', $session), [
            'closing_counted_amount' => 205000,
            'discrepancy_note'       => 'Monnaie manquante',
        ])->assertRedirect();

        $session->refresh();
        $this->assertSame('closed', $session->status);
        $this->assertSame(210000, $session->expected_cash_amount);
        $this->assertSame(-5000, $session->discrepancy_amount);
        $this->actingAs($t['admin'])->get(route('cash.pdf', $session))->assertOk();

        // 5. Déclarer perte de 1 unité (80 000 F coût d'achat) -> stock 17, bénéfice net impacté
        $this->actingAs($t['admin'])->post(route('losses.store'), [
            'product_id' => $t['product']->id,
            'type'       => 'damaged',
            'quantity'   => 1,
            'loss_date'  => date('Y-m-d'),
            'reason'     => 'Chute en vitrine',
        ])->assertRedirect();

        $this->assertSame(17, $t['product']->fresh()->stock_quantity);
        $fin = TenantContext::runFor($t['company']->id, fn () => app(FinanceService::class)->summary());
        // CA net = 300 000 - 100 000 = 200 000 ; COGS net = 160 000 ; Marge brute = 40 000 ; Perte = 80 000 => Net = -40 000
        $this->assertSame(200000, $fin['revenue']);
        $this->assertSame(80000, $fin['losses_total']);
        $this->assertSame(-40000, $fin['net_profit']);

        // 6. Inventaire physique multi-produits : compter 16 (écart -1) et valider -> stock passe à 16
        $this->actingAs($t['admin'])->post(route('inventory.store'), ['notes' => 'Inventaire test'])->assertRedirect();
        $inv = TenantContext::runFor($t['company']->id, fn () => InventorySession::firstOrFail());
        $invItem = TenantContext::runFor($t['company']->id, fn () => $inv->items()->firstOrFail());

        $this->actingAs($t['admin'])->post(route('inventory.finalize', $inv), [
            'items' => [$invItem->id => ['counted' => 16, 'reason' => 'Écart comptage']],
        ])->assertRedirect();

        $this->assertSame('completed', $inv->fresh()->status);
        $this->assertSame(16, $t['product']->fresh()->stock_quantity);
        $this->actingAs($t['admin'])->get(route('inventory.pdf', $inv))->assertOk();

        // 7. Achat reçu puis retour fournisseur partiel
        $this->actingAs($t['admin'])->post(route('purchases.store'), [
            'supplier_id'    => $t['supplier']->id,
            'payment_method' => 'cash',
            'amount_paid'    => 0,
            'items'          => [['product_id' => $t['product']->id, 'quantity' => 4, 'unit_cost' => 80000]],
        ])->assertRedirect();

        $pur = TenantContext::runFor($t['company']->id, fn () => Purchase::where('status', 'received')->firstOrFail());
        $purItem = TenantContext::runFor($t['company']->id, fn () => $pur->items()->firstOrFail());
        $this->assertSame(20, $t['product']->fresh()->stock_quantity);

        $this->actingAs($t['admin'])->post(route('purchases.returns.store', $pur), [
            'items'  => [$purItem->id => 1],
            'reason' => 'Boîte endommagée',
        ])->assertRedirect();

        $supRet = TenantContext::runFor($t['company']->id, fn () => SupplierReturn::firstOrFail());
        $this->assertSame(19, $t['product']->fresh()->stock_quantity);
        $this->assertSame(240000, $pur->fresh()->balance_due);
        $this->actingAs($t['admin'])->get(route('purchases.returns.pdf', $supRet))->assertOk();
    }

    public function test_priority3_and_4_quotes_orders_stores_tracking_promos_roles_search_and_reports(): void
    {
        $t = $this->setupTenant();

        // 1. Devis + PDF + conversion en facture
        $this->actingAs($t['admin'])->post(route('quotes.store'), [
            'client_id' => $t['client']->id,
            'items'     => [['product_id' => $t['product']->id, 'quantity' => 2, 'discount' => 0]],
        ])->assertRedirect();
        $quote = TenantContext::runFor($t['company']->id, fn () => Quote::firstOrFail());
        $this->actingAs($t['admin'])->get(route('quotes.pdf', $quote))->assertOk();
        $this->actingAs($t['admin'])->post(route('quotes.convert', $quote), ['amount_paid' => 200000])->assertRedirect();
        $this->assertSame('converted', $quote->fresh()->status);

        // 2. Commande client + livraison
        $this->actingAs($t['admin'])->post(route('orders.store'), [
            'client_id'    => $t['client']->id,
            'advance_paid' => 50000,
            'items'        => [['product_id' => $t['product']->id, 'quantity' => 1]],
        ])->assertRedirect();
        $order = TenantContext::runFor($t['company']->id, fn () => CustomerOrder::firstOrFail());
        $this->actingAs($t['admin'])->post(route('orders.deliver', $order), ['amount_paid' => 100000])->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->status);

        // 3. Multi-magasins & transfert inter-magasins
        $this->actingAs($t['admin'])->get(route('stores.index'))->assertOk();
        $this->actingAs($t['admin'])->post(route('stores.store'), ['name' => 'Succursale Nord', 'code' => 'MAG-02'])->assertRedirect();
        $stores = TenantContext::runFor($t['company']->id, fn () => Store::orderByDesc('is_default')->get());
        $this->assertCount(2, $stores);

        $this->actingAs($t['admin'])->post(route('stores.transfer'), [
            'from_store_id' => $stores[0]->id,
            'to_store_id'   => $stores[1]->id,
            'product_id'    => $t['product']->id,
            'quantity'      => 4,
            'notes'         => 'Réassort Nord',
        ])->assertRedirect();
        $trf = TenantContext::runFor($t['company']->id, fn () => StockTransfer::firstOrFail());
        $this->actingAs($t['admin'])->get(route('stores.transfers.pdf', $trf))->assertOk();

        // 4. IMEI / S/N + garantie + lots péremption + promotions + rôle personnalisé
        $this->actingAs($t['admin'])->post(route('tracking.serials.store'), [
            'product_id'    => $t['product']->id,
            'serial_number' => 'SN-AUDIT-001',
            'imei'          => '356938035643809',
            'status'        => 'sold',
            'client_id'     => $t['client']->id,
        ])->assertRedirect();
        $serial = TenantContext::runFor($t['company']->id, fn () => ProductSerial::firstOrFail());
        $this->assertNotNull($serial->warranty_expires_at);

        $this->actingAs($t['admin'])->post(route('tracking.batches.store'), [
            'product_id'   => $t['product']->id,
            'batch_number' => 'LOT-EXP-01',
            'quantity'     => 5,
            'expiry_date'  => now()->addDays(10)->toDateString(),
        ])->assertRedirect();
        $this->assertSame(1, TenantContext::runFor($t['company']->id, fn () => ProductBatch::count()));

        $this->actingAs($t['admin'])->post(route('promotions.store'), [
            'name'           => 'Promo 10%',
            'product_id'     => $t['product']->id,
            'discount_type'  => 'percent',
            'discount_value' => 10,
            'min_quantity'   => 1,
            'starts_at'      => now()->subDay()->toDateString(),
            'ends_at'        => now()->addDays(10)->toDateString(),
        ])->assertRedirect();
        $this->assertSame(1, TenantContext::runFor($t['company']->id, fn () => Promotion::count()));

        $this->actingAs($t['admin'])->post(route('admin.roles.store'), ['name' => 'Caissier Soir'])->assertRedirect();
        $this->assertTrue(Role::where('company_id', $t['company']->id)->where('name', 'caissier_soir')->exists());

        // 5. Recherche globale + Notifications + 7 nouveaux rapports
        $searchRes = $this->actingAs($t['admin'])->getJson(route('api.search', ['q' => '356938035643809']))->assertOk()->json();
        $this->assertNotEmpty($searchRes['results']);

        $notifRes = $this->actingAs($t['admin'])->getJson(route('api.notifications'))->assertOk()->json();
        $this->assertGreaterThanOrEqual(1, $notifRes['count']);

        foreach (['margins', 'profitable', 'reorder', 'by_payment', 'by_seller', 'losses', 'cash_sessions'] as $repType) {
            $this->actingAs($t['admin'])->get(route('reports.index', ['type' => $repType]))->assertOk();
            $this->actingAs($t['admin'])->get(route('reports.export-pdf', ['type' => $repType]))->assertOk();
            $this->actingAs($t['admin'])->get(route('reports.export-excel', ['type' => $repType]))->assertOk();
        }
    }
}
