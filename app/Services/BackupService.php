<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\CustomerDebt;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupService
{
    public function exportPayload(Company $company): array
    {
        return TenantContext::runFor($company->id, function () use ($company): array {
            return [
                'exported_at'     => now()->toIso8601String(),
                'platform'        => 'STOCKPRO CLOUD',
                'version'         => 2,
                'company'         => $company->only([
                    'id', 'name', 'business_sector', 'slug', 'email', 'phone', 'address',
                    'currency', 'invoice_footer', 'default_stock_alert', 'settings',
                ]),
                'payment_methods' => PaymentMethod::orderBy('sort_order')->get()->toArray(),
                'settings'        => Setting::all()->toArray(),
                'categories'      => Category::orderBy('id')->get()->toArray(),
                'products'        => Product::withTrashed()->orderBy('id')->get()->toArray(),
                'clients'         => Client::orderBy('id')->get()->toArray(),
                'suppliers'       => Supplier::orderBy('id')->get()->toArray(),
                'sales'           => Sale::with('items')->orderBy('id')->get()->toArray(),
                'purchases'       => Purchase::with('items')->orderBy('id')->get()->toArray(),
                'expenses'        => Expense::orderBy('id')->get()->toArray(),
                'customer_debts'  => CustomerDebt::orderBy('id')->get()->toArray(),
                'payments'        => Payment::orderBy('id')->get()->toArray(),
                'stock_movements' => StockMovement::orderBy('id')->get()->toArray(),
            ];
        });
    }

    public function storeSnapshot(Company $company): string
    {
        $payload = $this->exportPayload($company);
        $path = 'backups/company-' . $company->id . '/backup-' . ($company->slug ?: 'company') . '-' . now()->format('Ymd-His') . '.json';
        Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $path;
    }

    /**
     * Restaure une sauvegarde JSON dans l'espace de l'entreprise active.
     *
     * @return array<string, int>
     */
    public function restorePayload(Company $company, array $data, ?int $actorUserId = null): array
    {
        $userId = $actorUserId ?: Auth::id() ?: ($company->users()->value('id') ?? 1);

        $counts = [
            'categories' => 0,
            'products'   => 0,
            'clients'    => 0,
            'suppliers'  => 0,
            'sales'      => 0,
            'purchases'  => 0,
            'expenses'   => 0,
            'debts'      => 0,
            'payments'   => 0,
        ];

        TenantContext::runFor($company->id, function () use ($company, $data, $userId, &$counts): void {
            DB::transaction(function () use ($company, $data, $userId, &$counts): void {
                if (! empty($data['company']) && is_array($data['company'])) {
                    $c = $data['company'];
                    $company->update([
                        'business_sector'     => $c['business_sector'] ?? $company->business_sector,
                        'invoice_footer'      => $c['invoice_footer'] ?? $company->invoice_footer,
                        'default_stock_alert' => (int) ($c['default_stock_alert'] ?? $company->default_stock_alert),
                        'settings'            => is_array($c['settings'] ?? null) ? $c['settings'] : $company->settings,
                    ]);
                }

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

                $categoryMap = [];
                foreach ($data['categories'] ?? [] as $cat) {
                    if (empty($cat['name']) || empty($cat['slug'])) {
                        continue;
                    }
                    $model = Category::updateOrCreate(
                        ['slug' => $cat['slug']],
                        ['name' => $cat['name'], 'description' => $cat['description'] ?? null]
                    );
                    $categoryMap[$cat['id'] ?? $cat['slug']] = $model->id;
                    $counts['categories']++;
                }

                $clientMap = [];
                foreach ($data['clients'] ?? [] as $cli) {
                    if (empty($cli['name'])) {
                        continue;
                    }
                    $model = Client::updateOrCreate(
                        ['name' => $cli['name'], 'phone' => $cli['phone'] ?? null],
                        ['email' => $cli['email'] ?? null, 'address' => $cli['address'] ?? null]
                    );
                    if (isset($cli['id'])) {
                        $clientMap[$cli['id']] = $model->id;
                    }
                    $counts['clients']++;
                }

                $supplierMap = [];
                foreach ($data['suppliers'] ?? [] as $sup) {
                    if (empty($sup['name'])) {
                        continue;
                    }
                    $model = Supplier::updateOrCreate(
                        ['name' => $sup['name'], 'phone' => $sup['phone'] ?? null],
                        [
                            'company_name' => $sup['company_name'] ?? null,
                            'email'        => $sup['email'] ?? null,
                            'address'      => $sup['address'] ?? null,
                        ]
                    );
                    if (isset($sup['id'])) {
                        $supplierMap[$sup['id']] = $model->id;
                    }
                    $counts['suppliers']++;
                }

                $fallbackCatId = Category::value('id') ?? Category::create(['name' => 'Général', 'slug' => 'general'])->id;
                $productMap = [];

                foreach ($data['products'] ?? [] as $prod) {
                    if (empty($prod['designation']) || empty($prod['reference'])) {
                        continue;
                    }
                    $catId = $categoryMap[$prod['category_id'] ?? ''] ?? $fallbackCatId;
                    $supId = isset($prod['supplier_id']) ? ($supplierMap[$prod['supplier_id']] ?? null) : null;

                    $model = Product::withTrashed()->updateOrCreate(
                        ['reference' => $prod['reference']],
                        [
                            'category_id'          => $catId,
                            'supplier_id'          => $supId,
                            'designation'          => $prod['designation'],
                            'brand'                => $prod['brand'] ?? null,
                            'description'          => $prod['description'] ?? null,
                            'barcode'              => $prod['barcode'] ?? null,
                            'barcode_type'         => $prod['barcode_type'] ?? null,
                            'purchase_price'       => (int) ($prod['purchase_price'] ?? 0),
                            'sale_price'           => (int) ($prod['sale_price'] ?? 0),
                            'stock_quantity'       => (int) ($prod['stock_quantity'] ?? 0),
                            'stock_alert'          => (int) ($prod['stock_alert'] ?? 5),
                            'unit'                 => $prod['unit'] ?? 'pièce',
                            'secondary_unit'       => $prod['secondary_unit'] ?? null,
                            'unit_conversion_rate' => max(1, (int) ($prod['unit_conversion_rate'] ?? 1)),
                            'deleted_at'           => null,
                        ]
                    );
                    if (isset($prod['id'])) {
                        $productMap[$prod['id']] = $model->id;
                    }
                    $counts['products']++;
                }

                $purchaseMap = [];
                foreach ($data['purchases'] ?? [] as $pur) {
                    if (empty($pur['reference'])) {
                        continue;
                    }
                    $supId = $supplierMap[$pur['supplier_id'] ?? ''] ?? null;
                    if (! $supId) {
                        continue;
                    }

                    $existing = Purchase::where('reference', $pur['reference'])->first();
                    if ($existing) {
                        if (isset($pur['id'])) {
                            $purchaseMap[$pur['id']] = $existing->id;
                        }
                        continue;
                    }

                    $model = Purchase::create([
                        'reference'    => $pur['reference'],
                        'supplier_id'  => $supId,
                        'user_id'      => $userId,
                        'status'       => $pur['status'] ?? 'received',
                        'cancelled_at' => ! empty($pur['cancelled_at']) ? Carbon::parse($pur['cancelled_at']) : null,
                        'total_amount' => (int) ($pur['total_amount'] ?? 0),
                        'amount_paid'  => (int) ($pur['amount_paid'] ?? 0),
                        'balance_due'  => (int) ($pur['balance_due'] ?? 0),
                        'due_date'     => ! empty($pur['due_date']) ? Carbon::parse($pur['due_date'])->toDateString() : null,
                    ]);

                    foreach ($pur['items'] ?? [] as $item) {
                        $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                        if (! $prodId) {
                            continue;
                        }
                        PurchaseItem::create([
                            'purchase_id' => $model->id,
                            'product_id'  => $prodId,
                            'quantity'    => max(1, (int) ($item['quantity'] ?? 1)),
                            'unit_cost'   => (int) ($item['unit_cost'] ?? 0),
                            'subtotal'    => (int) ($item['subtotal'] ?? 0),
                        ]);
                    }

                    if (isset($pur['id'])) {
                        $purchaseMap[$pur['id']] = $model->id;
                    }
                    $counts['purchases']++;
                }

                $saleMap = [];
                foreach ($data['sales'] ?? [] as $sal) {
                    if (empty($sal['invoice_number'])) {
                        continue;
                    }
                    $existing = Sale::where('invoice_number', $sal['invoice_number'])->first();
                    if ($existing) {
                        if (isset($sal['id'])) {
                            $saleMap[$sal['id']] = $existing->id;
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
                        'user_id'         => $userId,
                    ]);

                    foreach ($sal['items'] ?? [] as $item) {
                        $prodId = $productMap[$item['product_id'] ?? ''] ?? null;
                        if (! $prodId) {
                            continue;
                        }
                        SaleItem::create([
                            'sale_id'        => $model->id,
                            'product_id'     => $prodId,
                            'quantity'       => max(1, (int) ($item['quantity'] ?? 1)),
                            'unit_price'     => (int) ($item['unit_price'] ?? 0),
                            'discount'       => (int) ($item['discount'] ?? 0),
                            'purchase_price' => (int) ($item['purchase_price'] ?? 0),
                            'subtotal'       => (int) ($item['subtotal'] ?? 0),
                        ]);
                    }

                    if (isset($sal['id'])) {
                        $saleMap[$sal['id']] = $model->id;
                    }
                    $counts['sales']++;
                }

                $debtMap = [];
                foreach ($data['customer_debts'] ?? [] as $debt) {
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
                            $debtMap[$debt['id']] = $existing->id;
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
                        $debtMap[$debt['id']] = $model->id;
                    }
                    $counts['debts']++;
                }

                foreach ($data['expenses'] ?? [] as $exp) {
                    if (empty($exp['category']) || ! isset($exp['amount']) || empty($exp['expense_date'])) {
                        continue;
                    }
                    $expDate = Carbon::parse($exp['expense_date'])->toDateString();
                    $exists = Expense::whereDate('expense_date', $expDate)
                        ->where('category', $exp['category'])
                        ->where('amount', (int) $exp['amount'])
                        ->where('description', $exp['description'] ?? null)
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    Expense::create([
                        'user_id'        => $userId,
                        'category'       => $exp['category'],
                        'description'    => $exp['description'] ?? null,
                        'amount'         => (int) $exp['amount'],
                        'payment_method' => $exp['payment_method'] ?? 'cash',
                        'expense_date'   => $expDate,
                    ]);
                    $counts['expenses']++;
                }

                foreach ($data['payments'] ?? [] as $pay) {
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
                    $exists = Payment::where('payable_type', $pay['payable_type'])
                        ->where('payable_id', $mappedId)
                        ->where('amount', (int) $pay['amount'])
                        ->where('method', $pay['method'] ?? 'cash')
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    Payment::create([
                        'user_id'               => $userId,
                        'payable_id'            => $mappedId,
                        'payable_type'          => $pay['payable_type'],
                        'method'                => $pay['method'] ?? 'cash',
                        'amount'                => (int) $pay['amount'],
                        'transaction_reference' => $pay['transaction_reference'] ?? null,
                        'paid_at'               => $paidAt,
                    ]);
                    $counts['payments']++;
                }
            });
        });

        return $counts;
    }
}
