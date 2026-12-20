<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\CustomerDebt;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventorySession;
use App\Models\Payment;
use App\Models\PaymentMethod;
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
use App\Models\Setting;
use App\Models\StockLoss;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Exporte, stocke sur disque persistant et restaure les données complètes
 * d'une seule entreprise (strictement isolé par tenant).
 */
class BackupService
{
    public const DEFAULT_RETENTION_COUNT = 30;

    public function __construct(
        private readonly TenantStorageService $tenantStorage,
    ) {}

    public function exportPayload(Company $company): array
    {
        return TenantContext::runFor($company->id, function () use ($company): array {
            return [
                'exported_at'        => now()->toIso8601String(),
                'platform'           => 'STOCKPRO CLOUD',
                'version'            => 3,
                'company'            => $company->only([
                    'id', 'name', 'business_sector', 'slug', 'email', 'phone', 'address',
                    'currency', 'invoice_footer', 'default_stock_alert', 'settings',
                ]),
                'payment_methods'    => PaymentMethod::orderBy('sort_order')->get()->toArray(),
                'settings'           => Setting::orderBy('id')->get()->toArray(),
                'stores'             => Store::orderBy('id')->get()->toArray(),
                'categories'         => Category::orderBy('id')->get()->toArray(),
                'products'           => Product::withTrashed()->orderBy('id')->get()->toArray(),
                'product_stores'     => ProductStore::orderBy('id')->get()->toArray(),
                'clients'            => Client::orderBy('id')->get()->toArray(),
                'suppliers'          => Supplier::orderBy('id')->get()->toArray(),
                'cash_sessions'      => CashSession::orderBy('id')->get()->toArray(),
                'purchases'          => Purchase::with('items')->orderBy('id')->get()->toArray(),
                'sales'              => Sale::with('items')->orderBy('id')->get()->toArray(),
                'customer_debts'     => CustomerDebt::orderBy('id')->get()->toArray(),
                'expenses'           => Expense::orderBy('id')->get()->toArray(),
                'payments'           => Payment::orderBy('id')->get()->toArray(),
                'quotes'             => Quote::with('items')->orderBy('id')->get()->toArray(),
                'customer_orders'    => CustomerOrder::with('items')->orderBy('id')->get()->toArray(),
                'sale_returns'       => SaleReturn::with('items')->orderBy('id')->get()->toArray(),
                'supplier_returns'   => SupplierReturn::with('items')->orderBy('id')->get()->toArray(),
                'stock_transfers'    => StockTransfer::with('items')->orderBy('id')->get()->toArray(),
                'inventory_sessions' => InventorySession::with('items')->orderBy('id')->get()->toArray(),
                'stock_losses'       => StockLoss::orderBy('id')->get()->toArray(),
                'product_batches'    => ProductBatch::orderBy('id')->get()->toArray(),
                'product_serials'    => ProductSerial::orderBy('id')->get()->toArray(),
                'promotions'         => Promotion::orderBy('id')->get()->toArray(),
                'stock_movements'    => StockMovement::orderBy('id')->get()->toArray(),
            ];
        });
    }

    public function storeSnapshot(Company $company, int $keepLast = self::DEFAULT_RETENTION_COUNT): string
    {
        $payload = $this->exportPayload($company);
        $path = $this->companyBackupDir($company->id)
            . '/backup-' . ($company->slug ?: 'company') . '-' . now()->format('Ymd-His') . '.json';

        $diskName = $this->tenantStorage->backupDiskName();
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        try {
            $written = $this->tenantStorage->backupDisk()->put($path, $encoded);
        } catch (\Throwable $e) {
            Log::error("[STOCKPRO] Échec critique de sauvegarde pour l'entreprise #{$company->id} ({$company->name}) sur [{$diskName}] : " . $e->getMessage(), [
                'company_id' => $company->id,
                'path'       => $path,
                'disk'       => $diskName,
            ]);

            throw new \RuntimeException("Échec de l'enregistrement de la sauvegarde sur le disque [{$diskName}].", 0, $e);
        }

        if ($written !== true) {
            Log::error("[STOCKPRO] Le disque [{$diskName}] a retourné false lors de l'écriture du snapshot de sauvegarde.", [
                'company_id' => $company->id,
                'path'       => $path,
                'disk'       => $diskName,
            ]);

            throw new \RuntimeException("Impossible d'écrire la sauvegarde sur le disque [{$diskName}].");
        }

        $this->pruneSnapshots($company, $keepLast);

        return $path;
    }

    /**
     * Liste les sauvegardes automatiques appartenant strictement à l'entreprise donnée.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listSnapshots(Company $company): array
    {
        $diskName = $this->tenantStorage->backupDiskName();
        $disk = $this->tenantStorage->backupDisk();
        $dir = $this->companyBackupDir($company->id);

        try {
            $files = $disk->files($dir);
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Impossible de lister les sauvegardes sur [{$diskName}] pour {$dir} : " . $e->getMessage());

            return [];
        }

        $items = [];
        foreach ($files as $file) {
            if (! $this->tenantStorage->backupBelongsToCompany($file, $company->id)) {
                continue;
            }

            try {
                $timestamp = (int) $disk->lastModified($file);
                $size = (int) $disk->size($file);
            } catch (\Throwable $e) {
                Log::warning("[STOCKPRO] Erreur de lecture des métadonnées du snapshot [{$file}] sur [{$diskName}] : " . $e->getMessage());
                continue;
            }

            $items[] = [
                'filename'                => basename($file),
                'path'                    => $file,
                'size'                    => $size,
                'last_modified'           => $timestamp,
                'last_modified_formatted' => $timestamp > 0 ? Carbon::createFromTimestamp($timestamp)->format('d/m/Y H:i') : '—',
            ];
        }

        usort($items, fn (array $a, array $b) => $b['last_modified'] <=> $a['last_modified']);

        return $items;
    }

    public function readSnapshot(Company $company, string $filename): ?string
    {
        $safeName = basename($filename);
        if ($safeName !== $filename) {
            return null;
        }

        $path = $this->companyBackupDir($company->id) . '/' . $safeName;
        if (! $this->tenantStorage->backupBelongsToCompany($path, $company->id)) {
            return null;
        }

        $disk = $this->tenantStorage->backupDisk();
        try {
            if (! $disk->exists($path)) {
                return null;
            }

            $content = $disk->get($path);

            return is_string($content) ? $content : null;
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Impossible de lire le snapshot [{$path}] : " . $e->getMessage());

            return null;
        }
    }

    public function deleteSnapshot(Company $company, string $filename): bool
    {
        $safeName = basename($filename);
        if ($safeName !== $filename) {
            return false;
        }

        $path = $this->companyBackupDir($company->id) . '/' . $safeName;
        if (! $this->tenantStorage->backupBelongsToCompany($path, $company->id)) {
            return false;
        }

        $disk = $this->tenantStorage->backupDisk();
        try {
            if (! $disk->exists($path)) {
                return false;
            }

            return (bool) $disk->delete($path);
        } catch (\Throwable $e) {
            Log::warning("[STOCKPRO] Impossible de supprimer le snapshot [{$path}] : " . $e->getMessage());

            return false;
        }
    }

    public function pruneSnapshots(Company $company, int $keepLast = self::DEFAULT_RETENTION_COUNT): void
    {
        if ($keepLast <= 0) {
            return;
        }

        $snapshots = $this->listSnapshots($company);
        if (count($snapshots) <= $keepLast) {
            return;
        }

        $disk = $this->tenantStorage->backupDisk();
        foreach (array_slice($snapshots, $keepLast) as $stale) {
            $disk->delete($stale['path']);
        }
    }

    /**
     * Restaure une sauvegarde JSON (v1, v2 ou v3) dans l'espace de l'entreprise active.
     *
     * @return array<string, int>
     */
    public function restorePayload(Company $company, array $data, ?int $actorUserId = null): array
    {
        $userId = $actorUserId ?: Auth::id() ?: ($company->users()->value('id') ?? 1);

        $counts = [
            'categories'       => 0,
            'stores'           => 0,
            'products'         => 0,
            'clients'          => 0,
            'suppliers'        => 0,
            'cash_sessions'    => 0,
            'purchases'        => 0,
            'sales'            => 0,
            'debts'            => 0,
            'expenses'         => 0,
            'payments'         => 0,
            'quotes'           => 0,
            'customer_orders'  => 0,
            'sale_returns'     => 0,
            'supplier_returns' => 0,
            'stock_transfers'  => 0,
            'inventories'      => 0,
            'stock_losses'     => 0,
            'batches'          => 0,
            'serials'          => 0,
            'promotions'       => 0,
            'stock_movements'  => 0,
        ];

        TenantContext::runFor($company->id, function () use ($company, $data, $userId, &$counts): void {
            DB::transaction(function () use ($company, $data, $userId, &$counts): void {
                $this->restoreCompanyProfile($company, $data);
                $this->restorePaymentMethodsAndSettings($data);

                [$storeMap, $storeCount] = $this->restoreStores($data['stores'] ?? []);
                $counts['stores'] = $storeCount;

                [$categoryMap, $catCount] = $this->restoreCategories($data['categories'] ?? []);
                $counts['categories'] = $catCount;

                [$clientMap, $cliCount] = $this->restoreClients($data['clients'] ?? []);
                $counts['clients'] = $cliCount;

                [$supplierMap, $supCount] = $this->restoreSuppliers($data['suppliers'] ?? []);
                $counts['suppliers'] = $supCount;

                [$productMap, $prodCount] = $this->restoreProducts($company, $data['products'] ?? [], $categoryMap, $supplierMap, $storeMap);
                $counts['products'] = $prodCount;

                $this->restoreProductStores($data['product_stores'] ?? [], $storeMap, $productMap);

                [$cashSessionMap, $cashCount] = $this->restoreCashSessions($data['cash_sessions'] ?? [], $userId);
                $counts['cash_sessions'] = $cashCount;

                [$purchaseMap, $purchaseItemMap, $purCount] = $this->restorePurchases($data['purchases'] ?? [], $supplierMap, $productMap, $userId);
                $counts['purchases'] = $purCount;

                [$saleMap, $saleItemMap, $salCount] = $this->restoreSales($data['sales'] ?? [], $clientMap, $productMap, $cashSessionMap, $userId);
                $counts['sales'] = $salCount;

                [$debtMap, $debtCount] = $this->restoreDebts($data['customer_debts'] ?? [], $clientMap, $userId);
                $counts['debts'] = $debtCount;

                $counts['expenses'] = $this->restoreExpenses($company, $data['expenses'] ?? [], $userId);
                $counts['payments'] = $this->restorePayments($data['payments'] ?? [], $saleMap, $purchaseMap, $debtMap, $cashSessionMap, $userId);
                $counts['quotes'] = $this->restoreQuotes($data['quotes'] ?? [], $clientMap, $productMap, $saleMap, $userId);
                $counts['customer_orders'] = $this->restoreCustomerOrders($data['customer_orders'] ?? [], $clientMap, $productMap, $saleMap, $userId);
                [$saleReturnMap, $saleReturnCount] = $this->restoreSaleReturns($data['sale_returns'] ?? [], $saleMap, $saleItemMap, $productMap, $cashSessionMap, $userId);
                $counts['sale_returns'] = $saleReturnCount;

                [$supplierReturnMap, $supplierReturnCount] = $this->restoreSupplierReturns($data['supplier_returns'] ?? [], $purchaseMap, $purchaseItemMap, $supplierMap, $productMap, $userId);
                $counts['supplier_returns'] = $supplierReturnCount;

                [$transferMap, $transferCount] = $this->restoreStockTransfers($data['stock_transfers'] ?? [], $storeMap, $productMap, $userId);
                $counts['stock_transfers'] = $transferCount;

                [$inventoryMap, $inventoryCount] = $this->restoreInventorySessions($data['inventory_sessions'] ?? [], $categoryMap, $productMap, $userId);
                $counts['inventories'] = $inventoryCount;

                $counts['stock_losses'] = $this->restoreStockLosses($data['stock_losses'] ?? [], $productMap, $userId);
                $counts['batches'] = $this->restoreProductBatches($data['product_batches'] ?? [], $productMap);
                $counts['serials'] = $this->restoreProductSerials($data['product_serials'] ?? [], $productMap, $purchaseMap, $saleMap, $clientMap);
                $counts['promotions'] = $this->restorePromotions($data['promotions'] ?? [], $productMap, $categoryMap);
                $counts['stock_movements'] = $this->restoreStockMovements(
                    $data['stock_movements'] ?? [],
                    $productMap,
                    $saleMap,
                    $purchaseMap,
                    $transferMap,
                    $saleReturnMap,
                    $supplierReturnMap,
                    $inventoryMap,
                    $userId
                );
            });
        });

        return $counts;
    }

    private function companyBackupDir(int $companyId): string
    {
        return 'backups/company-' . $companyId;
    }

    private function restoreCompanyProfile(Company $company, array $data): void
    {
        if (empty($data['company']) || ! is_array($data['company'])) {
            return;
        }

        $c = $data['company'];
        $company->update([
            'business_sector'     => $c['business_sector'] ?? $company->business_sector,
            'invoice_footer'      => $c['invoice_footer'] ?? $company->invoice_footer,
            'default_stock_alert' => (int) ($c['default_stock_alert'] ?? $company->default_stock_alert),
            'settings'            => is_array($c['settings'] ?? null) ? $c['settings'] : $company->settings,
        ]);
    }

    private function restorePaymentMethodsAndSettings(array $data): void
    {
        foreach ($data['payment_methods'] ?? [] as $pm) {
            if (empty($pm['code']) || empty($pm['name'])) {
                continue;
            }
            PaymentMethod::updateOrCreate(
                ['code' => $pm['code']],
                [
                    'name'       => $pm['name'],
                    'is_active'  => (bool) ($pm['is_active'] ?? true),
                    'is_default' => (bool) ($pm['is_default'] ?? false),
                    'sort_order' => (int) ($pm['sort_order'] ?? 0),
                ]
            );
        }

        foreach ($data['settings'] ?? [] as $st) {
            if (empty($st['key'])) {
                continue;
            }
            Setting::updateOrCreate(
                ['key' => $st['key']],
                ['value' => $st['value'] ?? null]
            );
        }
    }

    private function restoreStores(array $rows): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['name'])) {
                continue;
            }

            $lookup = ! empty($row['code'])
                ? ['code' => $row['code']]
                : ['name' => $row['name']];

            $model = Store::updateOrCreate(
                $lookup,
                [
                    'name'       => $row['name'],
                    'code'       => $row['code'] ?? null,
                    'address'    => $row['address'] ?? null,
                    'phone'      => $row['phone'] ?? null,
                    'is_default' => (bool) ($row['is_default'] ?? false),
                    'is_active'  => (bool) ($row['is_active'] ?? true),
                ]
            );

            if (isset($row['id'])) {
                $map[$row['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreCategories(array $rows): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $cat) {
            if (empty($cat['name']) || empty($cat['slug'])) {
                continue;
            }

            $model = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name'], 'description' => $cat['description'] ?? null]
            );
            $map[$cat['id'] ?? $cat['slug']] = $model->id;
            $count++;
        }

        return [$map, $count];
    }

    private function restoreClients(array $rows): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $cli) {
            if (empty($cli['name'])) {
                continue;
            }

            $model = Client::updateOrCreate(
                ['name' => $cli['name'], 'phone' => $cli['phone'] ?? null],
                [
                    'email'   => $cli['email'] ?? null,
                    'address' => $cli['address'] ?? null,
                    'city'    => $cli['city'] ?? null,
                    'notes'   => $cli['notes'] ?? null,
                ]
            );

            if (isset($cli['id'])) {
                $map[$cli['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreSuppliers(array $rows): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $sup) {
            if (empty($sup['name'])) {
                continue;
            }

            $model = Supplier::updateOrCreate(
                ['name' => $sup['name'], 'phone' => $sup['phone'] ?? null],
                [
                    'company_name' => $sup['company_name'] ?? null,
                    'email'        => $sup['email'] ?? null,
                    'address'      => $sup['address'] ?? null,
                    'city'         => $sup['city'] ?? null,
                    'notes'        => $sup['notes'] ?? null,
                ]
            );

            if (isset($sup['id'])) {
                $map[$sup['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreProducts(Company $company, array $rows, array $categoryMap, array $supplierMap, array $storeMap): array
    {
        $fallbackCatId = Category::value('id') ?? Category::create(['name' => 'Général', 'slug' => 'general'])->id;
        $map = [];
        $count = 0;

        foreach ($rows as $prod) {
            if (empty($prod['designation'])) {
                continue;
            }

            $catId = $categoryMap[$prod['category_id'] ?? ''] ?? $fallbackCatId;
            $supId = isset($prod['supplier_id']) ? ($supplierMap[$prod['supplier_id']] ?? null) : null;
            $storeId = isset($prod['store_id']) ? ($storeMap[$prod['store_id']] ?? null) : null;

            $photoPath = (! empty($prod['photo_path']) && $this->tenantStorage->mediaBelongsToCompany($prod['photo_path'], $company->id))
                ? $prod['photo_path']
                : null;

            $attributes = [
                'category_id'          => $catId,
                'subcategory'          => $prod['subcategory'] ?? null,
                'supplier_id'          => $supId,
                'store_id'             => $storeId,
                'designation'          => $prod['designation'],
                'brand'                => $prod['brand'] ?? null,
                'description'          => $prod['description'] ?? null,
                'reference'            => $prod['reference'] ?? null,
                'barcode'              => $prod['barcode'] ?? null,
                'barcode_type'         => $prod['barcode_type'] ?? null,
                'purchase_price'       => (int) ($prod['purchase_price'] ?? 0),
                'sale_price'           => (int) ($prod['sale_price'] ?? 0),
                'promo_price'          => isset($prod['promo_price']) ? (int) $prod['promo_price'] : null,
                'stock_quantity'       => (int) ($prod['stock_quantity'] ?? 0),
                'stock_alert'          => (int) ($prod['stock_alert'] ?? 5),
                'unit'                 => $prod['unit'] ?? 'pièce',
                'secondary_unit'       => $prod['secondary_unit'] ?? null,
                'unit_conversion_rate' => max(1, (int) ($prod['unit_conversion_rate'] ?? 1)),
                'secondary_unit_price' => isset($prod['secondary_unit_price']) ? (int) $prod['secondary_unit_price'] : null,
                'warranty_months'      => isset($prod['warranty_months']) ? (int) $prod['warranty_months'] : 0,
                'purchase_date'        => ! empty($prod['purchase_date']) ? Carbon::parse($prod['purchase_date'])->toDateString() : null,
                'expiry_date'          => ! empty($prod['expiry_date']) ? Carbon::parse($prod['expiry_date'])->toDateString() : null,
                'deleted_at'           => ! empty($prod['deleted_at']) ? Carbon::parse($prod['deleted_at']) : null,
            ];

            if ($photoPath !== null) {
                $attributes['photo_path'] = $photoPath;
            }

            if (! empty($prod['reference'])) {
                $lookup = ['reference' => $prod['reference']];
            } elseif (! empty($prod['barcode'])) {
                $lookup = ['barcode' => $prod['barcode']];
            } else {
                $lookup = ['designation' => $prod['designation'], 'category_id' => $catId];
            }

            $model = Product::withTrashed()->updateOrCreate($lookup, $attributes);

            if (isset($prod['id'])) {
                $map[$prod['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreProductStores(array $rows, array $storeMap, array $productMap): void
    {
        foreach ($rows as $row) {
            $storeId = $storeMap[$row['store_id'] ?? ''] ?? null;
            $productId = $productMap[$row['product_id'] ?? ''] ?? null;
            if (! $storeId || ! $productId) {
                continue;
            }

            ProductStore::updateOrCreate(
                ['store_id' => $storeId, 'product_id' => $productId],
                ['quantity' => (int) ($row['quantity'] ?? 0)]
            );
        }
    }

    private function restoreCashSessions(array $rows, int $userId): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference'])) {
                continue;
            }

            $existing = CashSession::where('reference', $row['reference'])->first();
            if ($existing) {
                if (isset($row['id'])) {
                    $map[$row['id']] = $existing->id;
                }
                continue;
            }

            $model = CashSession::create([
                'user_id'                => $userId,
                'closed_by'              => ! empty($row['closed_by']) ? $userId : null,
                'reference'              => $row['reference'],
                'status'                 => $row['status'] ?? 'closed',
                'opening_amount'         => (int) ($row['opening_amount'] ?? 0),
                'expected_cash_amount'   => (int) ($row['expected_cash_amount'] ?? 0),
                'expected_total_amount'  => (int) ($row['expected_total_amount'] ?? 0),
                'closing_counted_amount' => isset($row['closing_counted_amount']) ? (int) $row['closing_counted_amount'] : null,
                'discrepancy_amount'     => isset($row['discrepancy_amount']) ? (int) $row['discrepancy_amount'] : null,
                'notes'                  => $row['notes'] ?? null,
                'discrepancy_note'       => $row['discrepancy_note'] ?? null,
                'opened_at'              => ! empty($row['opened_at']) ? Carbon::parse($row['opened_at']) : now(),
                'closed_at'              => ! empty($row['closed_at']) ? Carbon::parse($row['closed_at']) : null,
            ]);

            if (isset($row['id'])) {
                $map[$row['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restorePurchases(array $rows, array $supplierMap, array $productMap, int $userId): array
    {
        $map = [];
        $itemMap = [];
        $count = 0;

        foreach ($rows as $pur) {
            if (empty($pur['reference'])) {
                continue;
            }
            $supId = $supplierMap[$pur['supplier_id'] ?? ''] ?? null;
            if (! $supId) {
                continue;
            }

            $existing = Purchase::with('items')->where('reference', $pur['reference'])->first();
            if ($existing) {
                if (isset($pur['id'])) {
                    $map[$pur['id']] = $existing->id;
                }
                foreach ($pur['items'] ?? [] as $item) {
                    $mappedProd = $productMap[$item['product_id'] ?? ''] ?? null;
                    if (! empty($item['id']) && $mappedProd) {
                        $foundItem = $existing->items->firstWhere('product_id', $mappedProd);
                        if ($foundItem) {
                            $itemMap[$item['id']] = $foundItem->id;
                        }
                    }
                }
                continue;
            }

            $model = Purchase::create([
                'reference'      => $pur['reference'],
                'purchase_date'  => ! empty($pur['purchase_date']) ? Carbon::parse($pur['purchase_date'])->toDateString() : null,
                'invoice_number' => $pur['invoice_number'] ?? null,
                'supplier_id'    => $supId,
                'user_id'        => $userId,
                'status'         => $pur['status'] ?? 'received',
                'cancelled_at'   => ! empty($pur['cancelled_at']) ? Carbon::parse($pur['cancelled_at']) : null,
                'total_amount'   => (int) ($pur['total_amount'] ?? 0),
                'discount'       => (int) ($pur['discount'] ?? 0),
                'amount_paid'    => (int) ($pur['amount_paid'] ?? 0),
                'balance_due'    => (int) ($pur['balance_due'] ?? 0),
                'due_date'       => ! empty($pur['due_date']) ? Carbon::parse($pur['due_date'])->toDateString() : null,
                'notes'          => $pur['notes'] ?? null,
            ]);

            foreach ($pur['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                $createdItem = PurchaseItem::create([
                    'purchase_id' => $model->id,
                    'product_id'  => $prodId,
                    'quantity'    => max(1, (int) ($item['quantity'] ?? 1)),
                    'unit_cost'   => (int) ($item['unit_cost'] ?? 0),
                    'subtotal'    => (int) ($item['subtotal'] ?? 0),
                ]);
                if (isset($item['id'])) {
                    $itemMap[$item['id']] = $createdItem->id;
                }
            }

            if (isset($pur['id'])) {
                $map[$pur['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $itemMap, $count];
    }

    private function restoreSales(array $rows, array $clientMap, array $productMap, array $cashSessionMap, int $userId): array
    {
        $map = [];
        $itemMap = [];
        $count = 0;

        foreach ($rows as $sal) {
            if (empty($sal['invoice_number'])) {
                continue;
            }

            $existing = Sale::with('items')->where('invoice_number', $sal['invoice_number'])->first();
            if ($existing) {
                if (isset($sal['id'])) {
                    $map[$sal['id']] = $existing->id;
                }
                foreach ($sal['items'] ?? [] as $item) {
                    $mappedProd = $productMap[$item['product_id'] ?? ''] ?? null;
                    if (! empty($item['id']) && $mappedProd) {
                        $foundItem = $existing->items->firstWhere('product_id', $mappedProd);
                        if ($foundItem) {
                            $itemMap[$item['id']] = $foundItem->id;
                        }
                    }
                }
                continue;
            }

            $model = Sale::create([
                'invoice_number'  => $sal['invoice_number'],
                'status'          => $sal['status'] ?? 'completed',
                'cancelled_at'    => ! empty($sal['cancelled_at']) ? Carbon::parse($sal['cancelled_at']) : null,
                'total_amount'    => (int) ($sal['total_amount'] ?? 0),
                'global_discount' => (int) ($sal['global_discount'] ?? 0),
                'amount_paid'     => (int) ($sal['amount_paid'] ?? 0),
                'amount_tendered' => (int) ($sal['amount_tendered'] ?? 0),
                'change_due'      => (int) ($sal['change_due'] ?? 0),
                'balance_due'     => (int) ($sal['balance_due'] ?? 0),
                'due_date'        => ! empty($sal['due_date']) ? Carbon::parse($sal['due_date'])->toDateString() : null,
                'client_id'       => isset($sal['client_id']) ? ($clientMap[$sal['client_id']] ?? null) : null,
                'cash_session_id' => isset($sal['cash_session_id']) ? ($cashSessionMap[$sal['cash_session_id']] ?? null) : null,
                'user_id'         => $userId,
            ]);

            foreach ($sal['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                $createdItem = SaleItem::create([
                    'sale_id'        => $model->id,
                    'product_id'     => $prodId,
                    'quantity'       => max(1, (int) ($item['quantity'] ?? 1)),
                    'unit_price'     => (int) ($item['unit_price'] ?? 0),
                    'discount'       => (int) ($item['discount'] ?? 0),
                    'purchase_price' => (int) ($item['purchase_price'] ?? 0),
                    'subtotal'       => (int) ($item['subtotal'] ?? 0),
                ]);
                if (isset($item['id'])) {
                    $itemMap[$item['id']] = $createdItem->id;
                }
            }

            if (isset($sal['id'])) {
                $map[$sal['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $itemMap, $count];
    }

    private function restoreDebts(array $rows, array $clientMap, int $userId): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $debt) {
            if (empty($debt['reference'])) {
                continue;
            }
            $cliId = $clientMap[$debt['client_id'] ?? ''] ?? null;
            if (! $cliId) {
                continue;
            }
            $existing = CustomerDebt::where('reference', $debt['reference'])->first();
            if ($existing) {
                if (isset($debt['id'])) {
                    $map[$debt['id']] = $existing->id;
                }
                continue;
            }
            $model = CustomerDebt::create([
                'client_id'   => $cliId,
                'user_id'     => $userId,
                'reference'   => $debt['reference'],
                'description' => $debt['description'] ?? null,
                'amount'      => (int) ($debt['amount'] ?? 0),
                'amount_paid' => (int) ($debt['amount_paid'] ?? 0),
                'balance_due' => (int) ($debt['balance_due'] ?? 0),
                'due_date'    => ! empty($debt['due_date']) ? Carbon::parse($debt['due_date'])->toDateString() : null,
                'status'      => $debt['status'] ?? 'unpaid',
            ]);
            if (isset($debt['id'])) {
                $map[$debt['id']] = $model->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreExpenses(Company $company, array $rows, int $userId): int
    {
        $count = 0;

        foreach ($rows as $exp) {
            if (empty($exp['category']) || ! isset($exp['amount']) || empty($exp['expense_date'])) {
                continue;
            }
            $expDate = Carbon::parse($exp['expense_date'])->toDateString();

            $exists = ! empty($exp['reference'])
                ? Expense::where('reference', $exp['reference'])->exists()
                : Expense::whereDate('expense_date', $expDate)
                    ->where('category', $exp['category'])
                    ->where('amount', (int) $exp['amount'])
                    ->where('description', $exp['description'] ?? null)
                    ->exists();

            if ($exists) {
                continue;
            }

            $attachmentPath = (! empty($exp['attachment_path']) && $this->tenantStorage->mediaBelongsToCompany($exp['attachment_path'], $company->id))
                ? $exp['attachment_path']
                : null;

            Expense::create([
                'user_id'         => $userId,
                'category'        => $exp['category'],
                'reference'       => $exp['reference'] ?? null,
                'attachment_path' => $attachmentPath,
                'description'     => $exp['description'] ?? null,
                'amount'          => (int) $exp['amount'],
                'payment_method'  => $exp['payment_method'] ?? 'cash',
                'expense_date'    => $expDate,
            ]);
            $count++;
        }

        return $count;
    }

    private function restorePayments(array $rows, array $saleMap, array $purchaseMap, array $debtMap, array $cashSessionMap, int $userId): int
    {
        $count = 0;

        foreach ($rows as $pay) {
            if (empty($pay['payable_type']) || empty($pay['payable_id']) || ! isset($pay['amount'])) {
                continue;
            }
            $mappedId = match ($pay['payable_type']) {
                Sale::class         => $saleMap[$pay['payable_id']] ?? null,
                Purchase::class     => $purchaseMap[$pay['payable_id']] ?? null,
                CustomerDebt::class => $debtMap[$pay['payable_id']] ?? null,
                default             => null,
            };
            if (! $mappedId) {
                continue;
            }

            $paidAt = ! empty($pay['paid_at']) ? Carbon::parse($pay['paid_at']) : now();
            $exists = ! empty($pay['receipt_number'])
                ? Payment::where('receipt_number', $pay['receipt_number'])->exists()
                : Payment::where('payable_type', $pay['payable_type'])
                    ->where('payable_id', $mappedId)
                    ->where('amount', (int) $pay['amount'])
                    ->where('method', $pay['method'] ?? 'cash')
                    ->exists();

            if ($exists) {
                continue;
            }

            Payment::create([
                'user_id'               => $userId,
                'cash_session_id'       => isset($pay['cash_session_id']) ? ($cashSessionMap[$pay['cash_session_id']] ?? null) : null,
                'payable_id'            => $mappedId,
                'payable_type'          => $pay['payable_type'],
                'method'                => $pay['method'] ?? 'cash',
                'amount'                => (int) $pay['amount'],
                'transaction_reference' => $pay['transaction_reference'] ?? null,
                'receipt_number'        => $pay['receipt_number'] ?? null,
                'paid_at'               => $paidAt,
            ]);
            $count++;
        }

        return $count;
    }

    private function restoreQuotes(array $rows, array $clientMap, array $productMap, array $saleMap, int $userId): int
    {
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference']) || Quote::where('reference', $row['reference'])->exists()) {
                continue;
            }

            $quote = Quote::create([
                'client_id'         => isset($row['client_id']) ? ($clientMap[$row['client_id']] ?? null) : null,
                'user_id'           => $userId,
                'converted_sale_id' => isset($row['converted_sale_id']) ? ($saleMap[$row['converted_sale_id']] ?? null) : null,
                'reference'         => $row['reference'],
                'status'            => $row['status'] ?? 'draft',
                'valid_until'       => ! empty($row['valid_until']) ? Carbon::parse($row['valid_until'])->toDateString() : null,
                'total_amount'      => (int) ($row['total_amount'] ?? 0),
                'notes'             => $row['notes'] ?? null,
            ]);

            foreach ($row['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                QuoteItem::create([
                    'quote_id'   => $quote->id,
                    'product_id' => $prodId,
                    'quantity'   => max(1, (int) ($item['quantity'] ?? 1)),
                    'unit_price' => (int) ($item['unit_price'] ?? 0),
                    'discount'   => (int) ($item['discount'] ?? 0),
                    'subtotal'   => (int) ($item['subtotal'] ?? 0),
                ]);
            }

            $count++;
        }

        return $count;
    }

    private function restoreCustomerOrders(array $rows, array $clientMap, array $productMap, array $saleMap, int $userId): int
    {
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference']) || CustomerOrder::where('reference', $row['reference'])->exists()) {
                continue;
            }

            $order = CustomerOrder::create([
                'client_id'         => isset($row['client_id']) ? ($clientMap[$row['client_id']] ?? null) : null,
                'user_id'           => $userId,
                'converted_sale_id' => isset($row['converted_sale_id']) ? ($saleMap[$row['converted_sale_id']] ?? null) : null,
                'reference'         => $row['reference'],
                'status'            => $row['status'] ?? 'pending',
                'delivery_date'     => ! empty($row['delivery_date']) ? Carbon::parse($row['delivery_date'])->toDateString() : null,
                'total_amount'      => (int) ($row['total_amount'] ?? 0),
                'advance_paid'      => (int) ($row['advance_paid'] ?? 0),
                'notes'             => $row['notes'] ?? null,
            ]);

            foreach ($row['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                CustomerOrderItem::create([
                    'customer_order_id' => $order->id,
                    'product_id'        => $prodId,
                    'quantity'          => max(1, (int) ($item['quantity'] ?? 1)),
                    'unit_price'        => (int) ($item['unit_price'] ?? 0),
                    'subtotal'          => (int) ($item['subtotal'] ?? 0),
                ]);
            }

            $count++;
        }

        return $count;
    }

    private function restoreSaleReturns(array $rows, array $saleMap, array $saleItemMap, array $productMap, array $cashSessionMap, int $userId): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference'])) {
                continue;
            }
            $existing = SaleReturn::where('reference', $row['reference'])->first();
            if ($existing) {
                if (isset($row['id'])) {
                    $map[$row['id']] = $existing->id;
                }
                continue;
            }
            $saleId = $saleMap[$row['sale_id'] ?? ''] ?? null;
            if (! $saleId) {
                continue;
            }

            $return = SaleReturn::create([
                'sale_id'               => $saleId,
                'user_id'               => $userId,
                'cash_session_id'       => isset($row['cash_session_id']) ? ($cashSessionMap[$row['cash_session_id']] ?? null) : null,
                'reference'             => $row['reference'],
                'total_returned'        => (int) ($row['total_returned'] ?? 0),
                'credit_applied_amount' => (int) ($row['credit_applied_amount'] ?? 0),
                'refund_amount'         => (int) ($row['refund_amount'] ?? 0),
                'refund_method'         => $row['refund_method'] ?? 'cash',
                'restock_items'         => (bool) ($row['restock_items'] ?? true),
                'reason'                => (string) ($row['reason'] ?? ''),
            ]);

            foreach ($row['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                SaleReturnItem::create([
                    'sale_return_id' => $return->id,
                    'sale_item_id'   => isset($item['sale_item_id']) ? ($saleItemMap[$item['sale_item_id']] ?? null) : null,
                    'product_id'     => $prodId,
                    'quantity'       => max(1, (int) ($item['quantity'] ?? 1)),
                    'unit_price'     => (int) ($item['unit_price'] ?? 0),
                    'purchase_price' => (int) ($item['purchase_price'] ?? 0),
                    'subtotal'       => (int) ($item['subtotal'] ?? 0),
                ]);
            }

            if (isset($row['id'])) {
                $map[$row['id']] = $return->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreSupplierReturns(array $rows, array $purchaseMap, array $purchaseItemMap, array $supplierMap, array $productMap, int $userId): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference'])) {
                continue;
            }
            $existing = SupplierReturn::where('reference', $row['reference'])->first();
            if ($existing) {
                if (isset($row['id'])) {
                    $map[$row['id']] = $existing->id;
                }
                continue;
            }
            $purId = $purchaseMap[$row['purchase_id'] ?? ''] ?? null;
            $supId = $supplierMap[$row['supplier_id'] ?? ''] ?? null;
            if (! $purId || ! $supId) {
                continue;
            }

            $return = SupplierReturn::create([
                'purchase_id'           => $purId,
                'supplier_id'           => $supId,
                'user_id'               => $userId,
                'reference'             => $row['reference'],
                'total_amount'          => (int) ($row['total_amount'] ?? 0),
                'credit_applied_amount' => (int) ($row['credit_applied_amount'] ?? 0),
                'refund_amount'         => (int) ($row['refund_amount'] ?? 0),
                'reason'                => (string) ($row['reason'] ?? ''),
            ]);

            foreach ($row['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                SupplierReturnItem::create([
                    'supplier_return_id' => $return->id,
                    'purchase_item_id'   => isset($item['purchase_item_id']) ? ($purchaseItemMap[$item['purchase_item_id']] ?? null) : null,
                    'product_id'         => $prodId,
                    'quantity'           => max(1, (int) ($item['quantity'] ?? 1)),
                    'unit_cost'          => (int) ($item['unit_cost'] ?? 0),
                    'subtotal'           => (int) ($item['subtotal'] ?? 0),
                ]);
            }

            if (isset($row['id'])) {
                $map[$row['id']] = $return->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreStockTransfers(array $rows, array $storeMap, array $productMap, int $userId): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference'])) {
                continue;
            }
            $existing = StockTransfer::where('reference', $row['reference'])->first();
            if ($existing) {
                if (isset($row['id'])) {
                    $map[$row['id']] = $existing->id;
                }
                continue;
            }
            $fromId = $storeMap[$row['from_store_id'] ?? ''] ?? null;
            $toId = $storeMap[$row['to_store_id'] ?? ''] ?? null;
            if (! $fromId || ! $toId) {
                continue;
            }

            $transfer = StockTransfer::create([
                'from_store_id' => $fromId,
                'to_store_id'   => $toId,
                'user_id'       => $userId,
                'reference'     => $row['reference'],
                'status'        => $row['status'] ?? 'completed',
                'notes'         => $row['notes'] ?? null,
            ]);

            foreach ($row['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id'        => $prodId,
                    'quantity'          => max(1, (int) ($item['quantity'] ?? 1)),
                ]);
            }

            if (isset($row['id'])) {
                $map[$row['id']] = $transfer->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreInventorySessions(array $rows, array $categoryMap, array $productMap, int $userId): array
    {
        $map = [];
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['reference'])) {
                continue;
            }
            $existing = InventorySession::where('reference', $row['reference'])->first();
            if ($existing) {
                if (isset($row['id'])) {
                    $map[$row['id']] = $existing->id;
                }
                continue;
            }

            $session = InventorySession::create([
                'user_id'      => $userId,
                'validated_by' => ! empty($row['validated_by']) ? $userId : null,
                'category_id'  => isset($row['category_id']) ? ($categoryMap[$row['category_id']] ?? null) : null,
                'reference'    => $row['reference'],
                'status'       => $row['status'] ?? 'in_progress',
                'notes'        => $row['notes'] ?? null,
                'completed_at' => ! empty($row['completed_at']) ? Carbon::parse($row['completed_at']) : null,
            ]);

            foreach ($row['items'] ?? [] as $item) {
                $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                if (! $prodId) {
                    continue;
                }
                InventoryItem::create([
                    'inventory_session_id' => $session->id,
                    'product_id'           => $prodId,
                    'expected_quantity'    => (int) ($item['expected_quantity'] ?? 0),
                    'counted_quantity'     => (int) ($item['counted_quantity'] ?? 0),
                    'variance'             => (int) ($item['variance'] ?? 0),
                    'unit_cost'            => (int) ($item['unit_cost'] ?? 0),
                    'variance_value'       => (int) ($item['variance_value'] ?? 0),
                    'reason'               => $item['reason'] ?? null,
                ]);
            }

            if (isset($row['id'])) {
                $map[$row['id']] = $session->id;
            }
            $count++;
        }

        return [$map, $count];
    }

    private function restoreStockLosses(array $rows, array $productMap, int $userId): int
    {
        $count = 0;

        foreach ($rows as $row) {
            $prodId = $productMap[$row['product_id'] ?? ''] ?? null;
            if (! $prodId || empty($row['loss_date'])) {
                continue;
            }

            $lossDate = Carbon::parse($row['loss_date'])->toDateString();
            $exists = StockLoss::where('product_id', $prodId)
                ->whereDate('loss_date', $lossDate)
                ->where('type', $row['type'] ?? 'damaged')
                ->where('quantity', (int) ($row['quantity'] ?? 1))
                ->where('reason', $row['reason'] ?? null)
                ->exists();

            if ($exists) {
                continue;
            }

            StockLoss::create([
                'product_id' => $prodId,
                'user_id'    => $userId,
                'type'       => $row['type'] ?? 'damaged',
                'quantity'   => max(1, (int) ($row['quantity'] ?? 1)),
                'unit_cost'  => (int) ($row['unit_cost'] ?? 0),
                'loss_value' => (int) ($row['loss_value'] ?? 0),
                'reason'     => (string) ($row['reason'] ?? ''),
                'loss_date'  => $lossDate,
            ]);
            $count++;
        }

        return $count;
    }

    private function restoreProductBatches(array $rows, array $productMap): int
    {
        $count = 0;

        foreach ($rows as $row) {
            $prodId = $productMap[$row['product_id'] ?? ''] ?? null;
            if (! $prodId || empty($row['batch_number'])) {
                continue;
            }

            ProductBatch::updateOrCreate(
                ['product_id' => $prodId, 'batch_number' => $row['batch_number']],
                [
                    'quantity'    => (int) ($row['quantity'] ?? 0),
                    'expiry_date' => ! empty($row['expiry_date']) ? Carbon::parse($row['expiry_date'])->toDateString() : now()->addYear()->toDateString(),
                    'notes'       => $row['notes'] ?? null,
                ]
            );
            $count++;
        }

        return $count;
    }

    private function restoreProductSerials(array $rows, array $productMap, array $purchaseMap, array $saleMap, array $clientMap): int
    {
        $count = 0;

        foreach ($rows as $row) {
            $prodId = $productMap[$row['product_id'] ?? ''] ?? null;
            if (! $prodId) {
                continue;
            }

            if (! empty($row['serial_number'])) {
                $lookup = ['serial_number' => $row['serial_number']];
            } elseif (! empty($row['imei'])) {
                $lookup = ['imei' => $row['imei']];
            } else {
                continue;
            }

            ProductSerial::updateOrCreate(
                $lookup,
                [
                    'product_id'          => $prodId,
                    'purchase_id'         => isset($row['purchase_id']) ? ($purchaseMap[$row['purchase_id']] ?? null) : null,
                    'sale_id'             => isset($row['sale_id']) ? ($saleMap[$row['sale_id']] ?? null) : null,
                    'client_id'           => isset($row['client_id']) ? ($clientMap[$row['client_id']] ?? null) : null,
                    'serial_number'       => $row['serial_number'] ?? null,
                    'imei'                => $row['imei'] ?? null,
                    'status'              => $row['status'] ?? 'in_stock',
                    'sold_at'             => ! empty($row['sold_at']) ? Carbon::parse($row['sold_at']) : null,
                    'warranty_expires_at' => ! empty($row['warranty_expires_at']) ? Carbon::parse($row['warranty_expires_at'])->toDateString() : null,
                    'notes'               => $row['notes'] ?? null,
                ]
            );
            $count++;
        }

        return $count;
    }

    private function restorePromotions(array $rows, array $productMap, array $categoryMap): int
    {
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['name'])) {
                continue;
            }

            Promotion::updateOrCreate(
                ['name' => $row['name']],
                [
                    'product_id'     => isset($row['product_id']) ? ($productMap[$row['product_id']] ?? null) : null,
                    'category_id'    => isset($row['category_id']) ? ($categoryMap[$row['category_id']] ?? null) : null,
                    'discount_type'  => $row['discount_type'] ?? 'percentage',
                    'discount_value' => (int) ($row['discount_value'] ?? 0),
                    'min_quantity'   => max(1, (int) ($row['min_quantity'] ?? 1)),
                    'starts_at'      => ! empty($row['starts_at']) ? Carbon::parse($row['starts_at'])->toDateString() : now()->toDateString(),
                    'ends_at'        => ! empty($row['ends_at']) ? Carbon::parse($row['ends_at'])->toDateString() : now()->addMonth()->toDateString(),
                    'is_active'      => (bool) ($row['is_active'] ?? true),
                ]
            );
            $count++;
        }

        return $count;
    }

    private function restoreStockMovements(
        array $rows,
        array $productMap,
        array $saleMap,
        array $purchaseMap,
        array $transferMap,
        array $saleReturnMap,
        array $supplierReturnMap,
        array $inventoryMap,
        int $userId
    ): int {
        $count = 0;

        foreach ($rows as $mov) {
            $prodId = $productMap[$mov['product_id'] ?? ''] ?? null;
            if (! $prodId || empty($mov['type']) || ! isset($mov['quantity'])) {
                continue;
            }

            $refId = $mov['reference_id'] ?? null;
            if (! empty($mov['reference_type']) && $refId) {
                $refId = match ($mov['reference_type']) {
                    Sale::class             => $saleMap[$refId] ?? null,
                    Purchase::class         => $purchaseMap[$refId] ?? null,
                    StockTransfer::class    => $transferMap[$refId] ?? null,
                    SaleReturn::class       => $saleReturnMap[$refId] ?? null,
                    SupplierReturn::class   => $supplierReturnMap[$refId] ?? null,
                    InventorySession::class => $inventoryMap[$refId] ?? null,
                    default                 => null,
                };
            }

            $exists = StockMovement::where('product_id', $prodId)
                ->where('type', $mov['type'])
                ->where('quantity', (int) $mov['quantity'])
                ->where('quantity_before', (int) ($mov['quantity_before'] ?? 0))
                ->where('quantity_after', (int) ($mov['quantity_after'] ?? 0))
                ->where('reason', $mov['reason'] ?? null)
                ->exists();

            if ($exists) {
                continue;
            }

            StockMovement::create([
                'product_id'      => $prodId,
                'user_id'         => $userId,
                'type'            => $mov['type'],
                'quantity'        => (int) $mov['quantity'],
                'reason'          => $mov['reason'] ?? null,
                'reference_type'  => $mov['reference_type'] ?? null,
                'reference_id'    => $refId,
                'quantity_before' => (int) ($mov['quantity_before'] ?? 0),
                'quantity_after'  => (int) ($mov['quantity_after'] ?? 0),
            ]);
            $count++;
        }

        return $count;
    }
}
