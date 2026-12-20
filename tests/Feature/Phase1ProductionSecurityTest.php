<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventorySession;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductSerial;
use App\Models\ProductStore;
use App\Models\Promotion;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockLoss;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\User;
use App\Services\BackupService;
use App\Services\CompanyProvisioningService;
use App\Services\TenantStorageService;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class Phase1ProductionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createCompanyAdmin(string $name, string $email): array
    {
        $company = app(CompanyProvisioningService::class)->createCompany(['name' => $name]);

        $admin = User::create([
            'company_id'        => $company->id,
            'name'              => "Admin {$name}",
            'email'             => $email,
            'email_verified_at' => now(),
            'password'          => Hash::make('Password123!'),
            'is_active'         => true,
        ]);

        TenantContext::runFor($company->id, fn () => $admin->assignRole('admin'));

        return [$company, $admin];
    }

    public function test_s3_persistent_media_storage_and_strict_tenant_file_isolation(): void
    {
        Storage::fake('s3');
        config([
            'filesystems.media_disk'  => 's3',
            'filesystems.backup_disk' => 's3',
        ]);

        [$companyA, $adminA] = $this->createCompanyAdmin('Entreprise A', 'admina@phase1.test');
        [$companyB, $adminB] = $this->createCompanyAdmin('Entreprise B', 'adminb@phase1.test');

        $catA = TenantContext::runFor($companyA->id, fn () => Category::create(['name' => 'Info A', 'slug' => 'info-a']));

        $photo = UploadedFile::fake()->image('pc.jpg', 100, 100);
        $this->actingAs($adminA)
            ->post(route('products.store'), [
                'designation'    => 'Ordinateur S3',
                'category_id'    => $catA->id,
                'purchase_price' => 150000,
                'sale_price'     => 220000,
                'stock_quantity' => 5,
                'stock_alert'    => 2,
                'unit'           => 'pièce',
                'photo'          => $photo,
            ])
            ->assertRedirect(route('products.index'));

        $productA = TenantContext::runFor($companyA->id, fn () => Product::where('designation', 'Ordinateur S3')->firstOrFail());
        $this->assertNotNull($productA->photo_path);
        $this->assertStringStartsWith('products/' . $companyA->id . '/', $productA->photo_path);
        Storage::disk('s3')->assertExists($productA->photo_path);

        // L'entreprise A accède à son propre fichier
        $this->actingAs($adminA)
            ->get(route('tenant.files.show', ['path' => $productA->photo_path]))
            ->assertOk();

        // L'entreprise B NE peut PAS lire le fichier de A ni traverser les répertoires
        $this->actingAs($adminB)
            ->get(route('tenant.files.show', ['path' => $productA->photo_path]))
            ->assertForbidden();

        $this->actingAs($adminB)
            ->get(route('tenant.files.show', ['path' => '../' . $productA->photo_path]))
            ->assertForbidden();

        // Dépense : ajout, remplacement et suppression nettoient réellement S3
        $pdf1 = UploadedFile::fake()->create('recu1.pdf', 50, 'application/pdf');
        $this->actingAs($adminA)
            ->post(route('expenses.store'), [
                'category'       => 'Transport',
                'amount'         => 12000,
                'payment_method' => 'cash',
                'expense_date'   => now()->toDateString(),
                'attachment'     => $pdf1,
            ])
            ->assertRedirect(route('expenses.index'));

        $expenseA = TenantContext::runFor($companyA->id, fn () => Expense::latest('id')->firstOrFail());
        $oldPath = $expenseA->attachment_path;
        Storage::disk('s3')->assertExists($oldPath);

        $this->actingAs($adminB)
            ->get(route('tenant.files.show', ['path' => $oldPath]))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->put(route('expenses.update', $expenseA), [
                'category'          => 'Transport',
                'amount'            => 12000,
                'payment_method'    => 'cash',
                'expense_date'      => now()->toDateString(),
                'remove_attachment' => '1',
            ])
            ->assertRedirect(route('expenses.index'));

        Storage::disk('s3')->assertMissing($oldPath);
    }

    public function test_storage_falls_back_safely_when_s3_credentials_are_missing(): void
    {
        config([
            'filesystems.media_disk'        => 's3',
            'filesystems.backup_disk'       => 's3',
            'filesystems.disks.s3.driver'   => 's3',
            'filesystems.disks.s3.key'      => null,
            'filesystems.disks.s3.secret'   => null,
            'filesystems.disks.s3.bucket'   => null,
        ]);

        $storage = app(TenantStorageService::class);
        $this->assertSame('public', $storage->mediaDiskName());
        $this->assertSame('local', $storage->backupDiskName());
    }

    public function test_backup_v3_exports_and_restores_all_modules_idempotently(): void
    {
        Storage::fake('s3');
        config([
            'filesystems.media_disk'  => 's3',
            'filesystems.backup_disk' => 's3',
        ]);

        [$sourceCompany, $sourceAdmin] = $this->createCompanyAdmin('Source Corp', 'source@phase1.test');

        TenantContext::runFor($sourceCompany->id, function () use ($sourceAdmin) {
            $store1 = Store::create(['name' => 'Magasin Principal', 'code' => 'MAG-1', 'is_default' => true]);
            $store2 = Store::create(['name' => 'Dépôt Annexe', 'code' => 'MAG-2', 'is_default' => false]);
            $cat = Category::create(['name' => 'Téléphonie', 'slug' => 'telephonie']);
            $client = Client::create(['name' => 'Jean Test', 'phone' => '01020304', 'city' => 'Cotonou', 'notes' => 'VIP']);
            $supplier = Supplier::create(['name' => 'Fournisseur Test', 'phone' => '05060708', 'city' => 'Abomey-Calavi', 'notes' => 'Grossiste']);

            // Produit volontairement SANS référence pour vérifier qu'il n'est plus ignoré
            $product = Product::create([
                'category_id'          => $cat->id,
                'subcategory'          => 'Smartphones',
                'supplier_id'          => $supplier->id,
                'store_id'             => $store1->id,
                'designation'          => 'Téléphone Sans Référence',
                'brand'                => 'Samsung',
                'barcode'              => '6191234567890',
                'barcode_type'         => 'EAN13',
                'purchase_price'       => 75000,
                'sale_price'           => 95000,
                'promo_price'          => 89000,
                'stock_quantity'       => 12,
                'stock_alert'          => 3,
                'unit'                 => 'pièce',
                'warranty_months'      => 12,
                'purchase_date'        => now()->subDays(10)->toDateString(),
            ]);

            ProductStore::create(['store_id' => $store1->id, 'product_id' => $product->id, 'quantity' => 10]);
            ProductStore::create(['store_id' => $store2->id, 'product_id' => $product->id, 'quantity' => 2]);

            $cashSession = CashSession::create([
                'user_id'         => $sourceAdmin->id,
                'reference'       => 'CAISSE-001',
                'status'          => 'closed',
                'opening_amount'  => 25000,
                'opened_at'       => now()->subHours(5),
                'closed_at'       => now()->subHour(),
            ]);

            $purchase = Purchase::create([
                'reference'      => 'ACH-V3-001',
                'purchase_date'  => now()->subDays(5)->toDateString(),
                'invoice_number' => 'F-SUP-99',
                'supplier_id'    => $supplier->id,
                'user_id'        => $sourceAdmin->id,
                'status'         => 'received',
                'total_amount'   => 150000,
                'discount'       => 5000,
                'amount_paid'    => 150000,
                'balance_due'    => 0,
                'notes'          => 'Livraison conforme',
            ]);
            $purchaseItem = PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id'  => $product->id,
                'quantity'    => 2,
                'unit_cost'   => 75000,
                'subtotal'    => 150000,
            ]);

            $sale = Sale::create([
                'invoice_number'  => 'FAC-V3-001',
                'status'          => 'completed',
                'total_amount'    => 95000,
                'amount_paid'     => 95000,
                'balance_due'     => 0,
                'client_id'       => $client->id,
                'user_id'         => $sourceAdmin->id,
                'cash_session_id' => $cashSession->id,
            ]);
            $saleItem = SaleItem::create([
                'sale_id'        => $sale->id,
                'product_id'     => $product->id,
                'quantity'       => 1,
                'unit_price'     => 95000,
                'purchase_price' => 75000,
                'subtotal'       => 95000,
            ]);

            $quote = Quote::create([
                'client_id'    => $client->id,
                'user_id'      => $sourceAdmin->id,
                'reference'    => 'DEV-V3-001',
                'status'       => 'sent',
                'total_amount' => 95000,
            ]);
            QuoteItem::create(['quote_id' => $quote->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 95000, 'subtotal' => 95000]);

            $order = CustomerOrder::create([
                'client_id'    => $client->id,
                'user_id'      => $sourceAdmin->id,
                'reference'    => 'CMD-V3-001',
                'status'       => 'pending',
                'total_amount' => 95000,
                'advance_paid' => 20000,
            ]);
            CustomerOrderItem::create(['customer_order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 95000, 'subtotal' => 95000]);

            $saleReturn = SaleReturn::create([
                'sale_id'               => $sale->id,
                'user_id'               => $sourceAdmin->id,
                'cash_session_id'       => $cashSession->id,
                'reference'             => 'RET-V3-001',
                'total_returned'        => 95000,
                'refund_amount'         => 95000,
                'refund_method'         => 'cash',
                'restock_items'         => true,
                'reason'                => 'Article défectueux',
            ]);
            SaleReturnItem::create([
                'sale_return_id' => $saleReturn->id,
                'sale_item_id'   => $saleItem->id,
                'product_id'     => $product->id,
                'quantity'       => 1,
                'unit_price'     => 95000,
                'purchase_price' => 75000,
                'subtotal'       => 95000,
            ]);

            $supReturn = SupplierReturn::create([
                'purchase_id'  => $purchase->id,
                'supplier_id'  => $supplier->id,
                'user_id'      => $sourceAdmin->id,
                'reference'    => 'RETF-V3-001',
                'total_amount' => 75000,
                'reason'       => 'Erreur fournisseur',
            ]);
            SupplierReturnItem::create([
                'supplier_return_id' => $supReturn->id,
                'purchase_item_id'   => $purchaseItem->id,
                'product_id'         => $product->id,
                'quantity'           => 1,
                'unit_cost'          => 75000,
                'subtotal'           => 75000,
            ]);

            $transfer = StockTransfer::create([
                'from_store_id' => $store1->id,
                'to_store_id'   => $store2->id,
                'user_id'       => $sourceAdmin->id,
                'reference'     => 'TRF-V3-001',
                'status'        => 'completed',
            ]);
            StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_id' => $product->id, 'quantity' => 2]);

            $inv = InventorySession::create([
                'user_id'     => $sourceAdmin->id,
                'category_id' => $cat->id,
                'reference'   => 'INV-V3-001',
                'status'      => 'completed',
            ]);
            InventoryItem::create([
                'inventory_session_id' => $inv->id,
                'product_id'           => $product->id,
                'expected_quantity'    => 12,
                'counted_quantity'     => 12,
                'variance'             => 0,
                'unit_cost'            => 75000,
                'variance_value'       => 0,
            ]);

            StockLoss::create([
                'product_id' => $product->id,
                'user_id'    => $sourceAdmin->id,
                'type'       => 'damaged',
                'quantity'   => 1,
                'unit_cost'  => 75000,
                'loss_value' => 75000,
                'loss_date'  => now()->toDateString(),
                'reason'     => 'Casse transport',
            ]);

            ProductBatch::create([
                'product_id'   => $product->id,
                'batch_number' => 'LOT-2026-V3',
                'quantity'     => 5,
                'expiry_date'  => now()->addMonths(6)->toDateString(),
            ]);

            ProductSerial::create([
                'product_id'    => $product->id,
                'purchase_id'   => $purchase->id,
                'serial_number' => 'SN-V3-0001',
                'status'        => 'in_stock',
            ]);

            Promotion::create([
                'product_id'     => $product->id,
                'name'           => 'Promo Décembre',
                'discount_type'  => 'percent',
                'discount_value' => 10,
                'min_quantity'   => 1,
                'starts_at'      => now()->toDateString(),
                'ends_at'        => now()->addDays(15)->toDateString(),
                'is_active'      => true,
            ]);
        });

        $backupService = app(BackupService::class);
        $payload = $backupService->exportPayload($sourceCompany);
        $this->assertSame(3, $payload['version']);

        [$targetCompany, $targetAdmin] = $this->createCompanyAdmin('Target Corp', 'target@phase1.test');

        $counts = $backupService->restorePayload($targetCompany, $payload, $targetAdmin->id);
        $this->assertSame(1, $counts['products']);
        $this->assertSame(2, $counts['stores']);
        $this->assertSame(1, $counts['cash_sessions']);
        $this->assertSame(1, $counts['quotes']);
        $this->assertSame(1, $counts['customer_orders']);
        $this->assertSame(1, $counts['sale_returns']);
        $this->assertSame(1, $counts['supplier_returns']);
        $this->assertSame(1, $counts['stock_transfers']);
        $this->assertSame(1, $counts['inventories']);
        $this->assertSame(1, $counts['stock_losses']);
        $this->assertSame(1, $counts['batches']);
        $this->assertSame(1, $counts['serials']);
        $this->assertSame(1, $counts['promotions']);

        TenantContext::runFor($targetCompany->id, function () {
            $prod = Product::where('barcode', '6191234567890')->first();
            $this->assertNotNull($prod);
            $this->assertSame('Smartphones', $prod->subcategory);
            $this->assertSame(89000, $prod->promo_price);
            $this->assertSame('Cotonou', Client::first()->city);
            $this->assertSame('F-SUP-99', Purchase::first()->invoice_number);
            $this->assertSame(2, ProductStore::count());
        });

        // Vérifier l'idempotence (une 2e restauration ne crée aucun doublon)
        $secondCounts = $backupService->restorePayload($targetCompany, $payload, $targetAdmin->id);
        $this->assertSame(0, $secondCounts['sales']);
        $this->assertSame(0, $secondCounts['purchases']);
        $this->assertSame(0, $secondCounts['quotes']);
        $this->assertSame(0, $secondCounts['stock_transfers']);
    }

    public function test_scheduled_snapshots_are_stored_on_persistent_disk_and_isolated_by_company(): void
    {
        Storage::fake('s3');
        config(['filesystems.backup_disk' => 's3']);

        [$companyA, $adminA] = $this->createCompanyAdmin('Snap A', 'snapa@phase1.test');
        [$companyB, $adminB] = $this->createCompanyAdmin('Snap B', 'snapb@phase1.test');

        Artisan::call('stockpro:backup-if-due');

        $this->assertSame(now()->toDateString(), PlatformSetting::getValue('last_auto_backup_date'));

        $snapsA = app(BackupService::class)->listSnapshots($companyA);
        $this->assertCount(1, $snapsA);
        $filenameA = $snapsA[0]['filename'];
        Storage::disk('s3')->assertExists($snapsA[0]['path']);

        // A télécharge son snapshot
        $this->actingAs($adminA)
            ->get(route('settings.backups.download', $filenameA))
            ->assertOk();

        // B reçoit 404 s'il essaie de télécharger ou supprimer le snapshot de A
        $this->actingAs($adminB)
            ->get(route('settings.backups.download', $filenameA))
            ->assertNotFound();

        $this->actingAs($adminB)
            ->delete(route('settings.backups.destroy', $filenameA))
            ->assertNotFound();
    }

    public function test_email_verification_and_password_reset_dispatch_real_notifications(): void
    {
        $this->assertTrue(in_array(MustVerifyEmail::class, class_implements(User::class), true));

        Notification::fake();
        config(['app.require_email_verification' => true]);

        $this->post('/register', [
            'company_name'          => 'Boutique Email Test',
            'name'                  => 'Koffi',
            'email'                 => 'koffi@phase1.test',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'koffi@phase1.test')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        // Sans vérification et avec VERIFY_EMAIL_REQUIRED=true, /dashboard redirige vers /verify-email
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));

        // Déconnexion puis demande de réinitialisation de mot de passe (route guest)
        $this->post('/logout');
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_s3_write_failure_throws_exception_and_never_marks_daily_backup_as_succeeded(): void
    {
        config([
            'filesystems.media_disk'        => 's3',
            'filesystems.backup_disk'       => 's3',
            'filesystems.disks.s3.driver'   => 's3',
            'filesystems.disks.s3.key'      => 'fake-key',
            'filesystems.disks.s3.secret'   => 'fake-secret',
            'filesystems.disks.s3.bucket'   => 'fake-bucket',
        ]);

        [$company, $admin] = $this->createCompanyAdmin('S3 Fail Corp', 's3fail@phase1.test');

        Storage::fake('public');

        $failingDisk = Mockery::mock(Filesystem::class);
        $failingDisk->shouldReceive('put')->andReturn(false);
        $failingDisk->shouldReceive('putFileAs')->andReturn(false);
        $failingDisk->shouldReceive('files')->andThrow(new \RuntimeException('S3 unreachable'));
        $failingDisk->shouldReceive('exists')->andThrow(new \RuntimeException('S3 unreachable'));

        Storage::set('s3', $failingDisk);

        // 1. Upload média : ne jamais convertir false en "" — exception explicite levée
        $photo = UploadedFile::fake()->image('fail.jpg', 50, 50);
        try {
            app(TenantStorageService::class)->storeUploadedFile($photo, 'products', $company->id);
            $this->fail('Une RuntimeException aurait dû être levée lorsque S3 retourne false.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('s3', $e->getMessage());
        }

        // 2. Sauvegarde : lève une exception et NE met PAS à jour last_auto_backup_date
        $exitCode = Artisan::call('stockpro:backup');
        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertNull(PlatformSetting::where('key', 'last_auto_backup_date')->value('value'));

        // 3. Résilience : listSnapshots() et resolveMediaDiskForPath() ne plantent pas si S3 lève une exception
        $this->assertSame([], app(BackupService::class)->listSnapshots($company));
        $this->assertNull(app(TenantStorageService::class)->resolveMediaDiskForPath('products/' . $company->id . '/missing.jpg'));

        // 4. Snapshot manuel depuis Paramètres affiche un flash erreur lisible (pas d'erreur 500)
        $this->actingAs($admin)
            ->post(route('settings.backups.snapshot'))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_employee_creation_with_verify_email_required_enabled_and_disabled(): void
    {
        Notification::fake();
        [$company, $admin] = $this->createCompanyAdmin('HR Corp', 'hradmin@phase1.test');

        // 1. VERIFY_EMAIL_REQUIRED = false -> employé activé immédiatement sans envoi d'e-mail
        config(['app.require_email_verification' => false]);
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name'                  => 'Vendeur Local',
                'email'                 => 'vendeurlocal@phase1.test',
                'password'              => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role'                  => 'vendeur',
                'is_active'             => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $vendeurLocal = User::where('email', 'vendeurlocal@phase1.test')->firstOrFail();
        $this->assertNotNull($vendeurLocal->email_verified_at);
        Notification::assertNotSentTo($vendeurLocal, VerifyEmail::class);

        // 2. VERIFY_EMAIL_REQUIRED = true (par défaut) -> envoi réel d'e-mail de vérification
        config(['app.require_email_verification' => true]);
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name'                  => 'Comptable Verify',
                'email'                 => 'comptableverify@phase1.test',
                'password'              => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role'                  => 'comptable',
                'is_active'             => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $comptableVerify = User::where('email', 'comptableverify@phase1.test')->firstOrFail();
        $this->assertNull($comptableVerify->email_verified_at);
        Notification::assertSentTo($comptableVerify, VerifyEmail::class);

        $this->actingAs($comptableVerify)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));

        // 3. VERIFY_EMAIL_REQUIRED = true avec skip_email_verification = 1 -> employé activé sans blocage
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name'                    => 'Caissier Interne',
                'email'                   => 'caissier@phase1.test',
                'password'                => 'Password123!',
                'password_confirmation'   => 'Password123!',
                'role'                    => 'vendeur',
                'is_active'               => '1',
                'skip_email_verification' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $caissier = User::where('email', 'caissier@phase1.test')->firstOrFail();
        $this->assertNotNull($caissier->email_verified_at);
        Notification::assertNotSentTo($caissier, VerifyEmail::class);

        $this->actingAs($caissier)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_stock_movements_remap_transfer_sale_return_and_supplier_return_references(): void
    {
        [$sourceCompany, $sourceAdmin] = $this->createCompanyAdmin('Mov Source', 'movsrc@phase1.test');

        $origRefs = TenantContext::runFor($sourceCompany->id, function () use ($sourceAdmin) {
            $store1 = Store::create(['name' => 'Magasin 1', 'code' => 'M1', 'is_default' => true]);
            $store2 = Store::create(['name' => 'Magasin 2', 'code' => 'M2', 'is_default' => false]);
            $cat = Category::create(['name' => 'Divers', 'slug' => 'divers']);
            $supplier = Supplier::create(['name' => 'Four Mvt']);
            $client = Client::create(['name' => 'Client Mvt']);
            $product = Product::create([
                'category_id'    => $cat->id,
                'store_id'       => $store1->id,
                'designation'    => 'Produit Mvt',
                'reference'      => 'MVT-01',
                'purchase_price' => 1000,
                'sale_price'     => 1500,
                'stock_quantity' => 20,
                'stock_alert'    => 2,
                'unit'           => 'pièce',
            ]);

            $purchase = Purchase::create([
                'reference'    => 'ACH-MVT-1',
                'supplier_id'  => $supplier->id,
                'user_id'      => $sourceAdmin->id,
                'status'       => 'received',
                'total_amount' => 5000,
                'amount_paid'  => 5000,
                'balance_due'  => 0,
            ]);
            $pItem = PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id'  => $product->id,
                'quantity'    => 5,
                'unit_cost'   => 1000,
                'subtotal'    => 5000,
            ]);

            $sale = Sale::create([
                'invoice_number' => 'FAC-MVT-1',
                'status'         => 'completed',
                'total_amount'   => 3000,
                'amount_paid'    => 3000,
                'balance_due'    => 0,
                'client_id'      => $client->id,
                'user_id'        => $sourceAdmin->id,
            ]);
            $sItem = SaleItem::create([
                'sale_id'        => $sale->id,
                'product_id'     => $product->id,
                'quantity'       => 2,
                'unit_price'     => 1500,
                'purchase_price' => 1000,
                'subtotal'       => 3000,
            ]);

            $transfer = StockTransfer::create([
                'from_store_id' => $store1->id,
                'to_store_id'   => $store2->id,
                'user_id'       => $sourceAdmin->id,
                'reference'     => 'TRF-MVT-1',
                'status'        => 'completed',
            ]);
            StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_id' => $product->id, 'quantity' => 3]);

            $saleReturn = SaleReturn::create([
                'sale_id'        => $sale->id,
                'user_id'        => $sourceAdmin->id,
                'reference'      => 'RET-MVT-1',
                'total_returned' => 1500,
                'refund_amount'  => 1500,
                'refund_method'  => 'cash',
                'restock_items'  => true,
                'reason'         => 'Retour client test',
            ]);
            SaleReturnItem::create([
                'sale_return_id' => $saleReturn->id,
                'sale_item_id'   => $sItem->id,
                'product_id'     => $product->id,
                'quantity'       => 1,
                'unit_price'     => 1500,
                'purchase_price' => 1000,
                'subtotal'       => 1500,
            ]);

            $supReturn = SupplierReturn::create([
                'purchase_id'  => $purchase->id,
                'supplier_id'  => $supplier->id,
                'user_id'      => $sourceAdmin->id,
                'reference'    => 'RETF-MVT-1',
                'total_amount' => 1000,
                'reason'       => 'Retour fournisseur test',
            ]);
            SupplierReturnItem::create([
                'supplier_return_id' => $supReturn->id,
                'purchase_item_id'   => $pItem->id,
                'product_id'         => $product->id,
                'quantity'           => 1,
                'unit_cost'          => 1000,
                'subtotal'           => 1000,
            ]);

            StockMovement::create([
                'product_id'      => $product->id,
                'user_id'         => $sourceAdmin->id,
                'type'            => 'transfer',
                'quantity'        => 3,
                'reason'          => 'Transfert test',
                'reference_type'  => StockTransfer::class,
                'reference_id'    => $transfer->id,
                'quantity_before' => 20,
                'quantity_after'  => 17,
            ]);
            StockMovement::create([
                'product_id'      => $product->id,
                'user_id'         => $sourceAdmin->id,
                'type'            => 'in',
                'quantity'        => 1,
                'reason'          => 'Retour vente test',
                'reference_type'  => SaleReturn::class,
                'reference_id'    => $saleReturn->id,
                'quantity_before' => 17,
                'quantity_after'  => 18,
            ]);
            StockMovement::create([
                'product_id'      => $product->id,
                'user_id'         => $sourceAdmin->id,
                'type'            => 'out',
                'quantity'        => 1,
                'reason'          => 'Retour fournisseur test',
                'reference_type'  => SupplierReturn::class,
                'reference_id'    => $supReturn->id,
                'quantity_before' => 18,
                'quantity_after'  => 17,
            ]);

            return [$transfer->id, $saleReturn->id, $supReturn->id];
        });

        $payload = app(BackupService::class)->exportPayload($sourceCompany);

        // Créer d'abord une autre entreprise factice pour décaler les IDs auto-incrémentés dans targetCompany
        $this->createCompanyAdmin('Offset Corp', 'offset@phase1.test');
        [$targetCompany, $targetAdmin] = $this->createCompanyAdmin('Mov Target', 'movtgt@phase1.test');

        $counts = app(BackupService::class)->restorePayload($targetCompany, $payload, $targetAdmin->id);
        $this->assertSame(3, $counts['stock_movements']);

        TenantContext::runFor($targetCompany->id, function () use ($origRefs) {
            $newTransfer = StockTransfer::where('reference', 'TRF-MVT-1')->firstOrFail();
            $newSaleReturn = SaleReturn::where('reference', 'RET-MVT-1')->firstOrFail();
            $newSupReturn = SupplierReturn::where('reference', 'RETF-MVT-1')->firstOrFail();

            $movTransfer = StockMovement::where('reference_type', StockTransfer::class)->firstOrFail();
            $movSaleRet = StockMovement::where('reference_type', SaleReturn::class)->firstOrFail();
            $movSupRet = StockMovement::where('reference_type', SupplierReturn::class)->firstOrFail();

            $this->assertSame($newTransfer->id, (int) $movTransfer->reference_id);
            $this->assertSame($newSaleReturn->id, (int) $movSaleRet->reference_id);
            $this->assertSame($newSupReturn->id, (int) $movSupRet->reference_id);
            $this->assertNotNull($origRefs);
        });
    }

    public function test_tenant_file_controller_enforces_folder_permissions_and_seeder_does_not_recreate_demo_accounts(): void
    {
        Storage::fake('public');
        config(['filesystems.media_disk' => 'public']);

        [$company, $admin] = $this->createCompanyAdmin('Perm Corp', 'permadmin@phase1.test');

        $vendeur = User::create([
            'company_id'        => $company->id,
            'name'              => 'Vendeur Perm',
            'email'             => 'vendeurperm@phase1.test',
            'email_verified_at' => now(),
            'password'          => Hash::make('Password123!'),
            'is_active'         => true,
        ]);
        $comptable = User::create([
            'company_id'        => $company->id,
            'name'              => 'Comptable Perm',
            'email'             => 'comptableperm@phase1.test',
            'email_verified_at' => now(),
            'password'          => Hash::make('Password123!'),
            'is_active'         => true,
        ]);
        TenantContext::runFor($company->id, function () use ($vendeur, $comptable) {
            $vendeur->assignRole('vendeur');
            $comptable->assignRole('comptable');
        });

        $storage = app(TenantStorageService::class);
        $logoPath = $storage->storeUploadedFile(UploadedFile::fake()->image('logo.png', 40, 40), 'logos', $company->id);
        $prodPath = $storage->storeUploadedFile(UploadedFile::fake()->image('prod.jpg', 40, 40), 'products', $company->id);
        $expPath = $storage->storeUploadedFile(UploadedFile::fake()->create('note.pdf', 20, 'application/pdf'), 'expenses', $company->id);

        // Le vendeur voit logos et photos produits, mais PAS les justificatifs de dépenses
        $this->actingAs($vendeur)->get(route('tenant.files.show', ['path' => $logoPath]))->assertOk();
        $this->actingAs($vendeur)->get(route('tenant.files.show', ['path' => $prodPath]))->assertOk();
        $this->actingAs($vendeur)->get(route('tenant.files.show', ['path' => $expPath]))->assertForbidden();

        // Le comptable et l'admin accèdent aux justificatifs de dépenses
        $this->actingAs($comptable)->get(route('tenant.files.show', ['path' => $expPath]))->assertOk();
        $this->actingAs($admin)->get(route('tenant.files.show', ['path' => $expPath]))->assertOk();

        // Vérifier que DatabaseSeeder ne recrée plus les comptes démo une fois initialisé
        app(DatabaseSeeder::class)->run();
        $this->assertSame('1', PlatformSetting::getValue('initial_seed_completed'));

        User::where('email', 'vendeur@stockpro.cloud')->delete();
        $this->assertDatabaseMissing('users', ['email' => 'vendeur@stockpro.cloud']);

        app(DatabaseSeeder::class)->run();
        $this->assertDatabaseMissing('users', ['email' => 'vendeur@stockpro.cloud']);
    }

    public function test_backblaze_checksum_defaults_and_company_logo_appears_in_settings_and_receipts(): void
    {
        $this->assertSame('when_required', config('filesystems.disks.s3.request_checksum_calculation'));
        $this->assertSame('when_required', config('filesystems.disks.s3.response_checksum_validation'));

        Storage::fake('s3');
        config(['filesystems.media_disk' => 's3']);

        [$company, $admin] = $this->createCompanyAdmin('Logo Corp', 'logocorp@phase1.test');

        $logo = UploadedFile::fake()->image('cm7logo.png', 120, 120);
        $this->actingAs($admin)
            ->put(route('settings.update'), [
                'company_name'        => 'CM7TECHNOLOGIE',
                'currency'            => 'XOF',
                'default_stock_alert' => 5,
                'items_per_page'      => 20,
                'logo'                => $logo,
            ])
            ->assertRedirect(route('settings.edit'));

        $company->refresh();
        $this->assertNotNull($company->logo_path);
        Storage::disk('s3')->assertExists($company->logo_path);

        // Paramètres affiche l'URL sécurisée du logo
        $this->actingAs($admin)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee(urlencode($company->logo_path), false);

        // Facture A4 et reçu A5 intègrent bien logo_data_uri via DocumentService
        $sale = TenantContext::runFor($company->id, function () use ($admin) {
            return Sale::create([
                'invoice_number' => 'FAC-LOGO-01',
                'status'         => 'completed',
                'total_amount'   => 10000,
                'amount_paid'    => 10000,
                'balance_due'    => 0,
                'user_id'        => $admin->id,
            ]);
        });

        $header = TenantContext::runFor($company->id, fn () => app(\App\Services\DocumentService::class)->companyHeader());
        $this->assertStringStartsWith('data:image/png;base64,', (string) $header['logo_data_uri']);

        $receiptHtml = view('sales.receipt', [
            'sale'        => $sale->load(['items.product', 'payments', 'client', 'seller']),
            'company'     => $header,
            'methodLabel' => 'Espèces',
        ])->render();
        $this->assertStringContainsString($header['logo_data_uri'], $receiptHtml);

        $invoiceHtml = view('documents.sale-invoice', [
            'sale'        => $sale->load(['items.product', 'payments', 'client', 'seller']),
            'company'     => $header,
            'methodLabel' => 'Espèces',
        ])->render();
        $this->assertStringContainsString($header['logo_data_uri'], $invoiceHtml);
    }
}
