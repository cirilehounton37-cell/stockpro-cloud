<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReturnService
{
    public function createSaleReturn(Sale $sale, array $data, User $user): SaleReturn
    {
        return DB::transaction(function () use ($sale, $data, $user): SaleReturn {
            $lockedSale = Sale::lockForUpdate()->with(['items.product', 'returns.items'])->findOrFail($sale->id);

            if ($lockedSale->status !== 'completed') {
                throw new \Exception('Impossible d\'enregistrer un retour sur une vente annulée.');
            }

            $alreadyReturnedByItem = [];
            foreach ($lockedSale->returns as $ret) {
                foreach ($ret->items as $rItem) {
                    $alreadyReturnedByItem[$rItem->sale_item_id] = ($alreadyReturnedByItem[$rItem->sale_item_id] ?? 0) + (int) $rItem->quantity;
                }
            }

            $saleItems = $lockedSale->items->keyBy('id');
            $lines = [];
            $totalReturned = 0;

            foreach ($data['items'] ?? [] as $saleItemId => $qtyRaw) {
                $qty = (int) $qtyRaw;
                if ($qty <= 0) {
                    continue;
                }
                $saleItem = $saleItems->get((int) $saleItemId);
                if (! $saleItem) {
                    throw new \Exception('Ligne de vente invalide pour le retour.');
                }

                $remaining = (int) $saleItem->quantity - ($alreadyReturnedByItem[$saleItem->id] ?? 0);
                if ($qty > $remaining) {
                    throw new \Exception("Quantité retournée ({$qty}) supérieure à la quantité restante ({$remaining}) pour " . ($saleItem->product->designation ?? 'ce produit') . '.');
                }

                $netUnit = (int) round((int) $saleItem->subtotal / max(1, (int) $saleItem->quantity));
                $subtotal = $qty === $remaining && $qty === (int) $saleItem->quantity
                    ? (int) $saleItem->subtotal
                    : $netUnit * $qty;

                $totalReturned += $subtotal;
                $lines[] = [
                    'sale_item_id'   => $saleItem->id,
                    'product_id'     => $saleItem->product_id,
                    'quantity'       => $qty,
                    'unit_price'     => $netUnit,
                    'purchase_price' => (int) $saleItem->purchase_price,
                    'subtotal'       => $subtotal,
                ];
            }

            if (empty($lines)) {
                throw new \Exception('Veuillez saisir au moins un article à retourner.');
            }

            $year = date('Y');
            $last = SaleReturn::where('reference', 'like', "RET-{$year}-%")->lockForUpdate()->orderBy('reference', 'desc')->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('RET-%s-%04d', $year, $next);

            $creditApplied = min($totalReturned, (int) $lockedSale->balance_due);
            $refundAmount = max(0, $totalReturned - $creditApplied);
            $restock = (bool) ($data['restock_items'] ?? true);
            $openSessionId = CashSession::where('status', 'open')->latest('opened_at')->value('id');

            $saleReturn = SaleReturn::create([
                'sale_id'               => $lockedSale->id,
                'user_id'               => $user->id,
                'cash_session_id'       => $openSessionId,
                'reference'             => $reference,
                'total_returned'        => $totalReturned,
                'credit_applied_amount' => $creditApplied,
                'refund_amount'         => $refundAmount,
                'refund_method'         => $data['refund_method'] ?? 'cash',
                'restock_items'         => $restock,
                'reason'                => $data['reason'],
            ]);

            $stockService = app(StockService::class);
            foreach ($lines as $line) {
                $line['sale_return_id'] = $saleReturn->id;
                SaleReturnItem::create($line);

                if ($restock) {
                    $stockService->increase(
                        $line['product_id'],
                        $line['quantity'],
                        'IN',
                        "Retour client {$reference} ({$lockedSale->invoice_number})",
                        'sale_return',
                        $saleReturn->id,
                        $user->id
                    );
                }
            }

            $lockedSale->balance_due = max(0, (int) $lockedSale->balance_due - $creditApplied);
            if ($refundAmount > 0) {
                $lockedSale->amount_paid = max(0, (int) $lockedSale->amount_paid - $refundAmount);
                Payment::create([
                    'user_id'               => $user->id,
                    'cash_session_id'       => $openSessionId,
                    'payable_id'            => $lockedSale->id,
                    'payable_type'          => Sale::class,
                    'method'                => $data['refund_method'] ?? 'cash',
                    'amount'                => -$refundAmount,
                    'transaction_reference' => "Remboursement {$reference}",
                    'paid_at'               => now(),
                ]);
            }
            $lockedSale->save();

            AuditService::log(
                'sale.return_created',
                "Retour client {$reference} sur {$lockedSale->invoice_number} ({$totalReturned} FCFA)",
                $saleReturn,
                ['refund_amount' => $refundAmount, 'credit_applied' => $creditApplied]
            );

            return $saleReturn;
        });
    }

    public function createSupplierReturn(Purchase $purchase, array $data, User $user): SupplierReturn
    {
        return DB::transaction(function () use ($purchase, $data, $user): SupplierReturn {
            $lockedPurchase = Purchase::lockForUpdate()->with(['items.product', 'returns.items'])->findOrFail($purchase->id);

            if ($lockedPurchase->status !== 'received') {
                throw new \Exception('Seul un achat déjà réceptionné peut faire l\'objet d\'un retour fournisseur.');
            }

            $alreadyReturnedByItem = [];
            foreach ($lockedPurchase->returns as $ret) {
                foreach ($ret->items as $rItem) {
                    $alreadyReturnedByItem[$rItem->purchase_item_id] = ($alreadyReturnedByItem[$rItem->purchase_item_id] ?? 0) + (int) $rItem->quantity;
                }
            }

            $purchaseItems = $lockedPurchase->items->keyBy('id');
            $lines = [];
            $totalAmount = 0;

            foreach ($data['items'] ?? [] as $purchaseItemId => $qtyRaw) {
                $qty = (int) $qtyRaw;
                if ($qty <= 0) {
                    continue;
                }
                $pItem = $purchaseItems->get((int) $purchaseItemId);
                if (! $pItem) {
                    throw new \Exception('Ligne d\'achat invalide.');
                }
                $remaining = (int) $pItem->quantity - ($alreadyReturnedByItem[$pItem->id] ?? 0);
                if ($qty > $remaining) {
                    throw new \Exception("Quantité retournée ({$qty}) supérieure au restant ({$remaining}).");
                }
                $product = Product::withTrashed()->lockForUpdate()->findOrFail($pItem->product_id);
                if ($product->stock_quantity < $qty) {
                    throw new \Exception("Stock insuffisant pour retourner {$qty} {$product->unit} de {$product->designation} (disponible : {$product->stock_quantity}).");
                }

                $subtotal = $qty * (int) $pItem->unit_cost;
                $totalAmount += $subtotal;
                $lines[] = [
                    'purchase_item_id' => $pItem->id,
                    'product_id'       => $pItem->product_id,
                    'quantity'         => $qty,
                    'unit_cost'        => (int) $pItem->unit_cost,
                    'subtotal'         => $subtotal,
                ];
            }

            if (empty($lines)) {
                throw new \Exception('Veuillez saisir au moins un produit à retourner au fournisseur.');
            }

            $year = date('Y');
            $last = SupplierReturn::where('reference', 'like', "RFR-{$year}-%")->lockForUpdate()->orderBy('reference', 'desc')->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('RFR-%s-%04d', $year, $next);

            $creditApplied = min($totalAmount, (int) $lockedPurchase->balance_due);
            $refundAmount = max(0, $totalAmount - $creditApplied);

            $supReturn = SupplierReturn::create([
                'purchase_id'           => $lockedPurchase->id,
                'supplier_id'           => $lockedPurchase->supplier_id,
                'user_id'               => $user->id,
                'reference'             => $reference,
                'total_amount'          => $totalAmount,
                'credit_applied_amount' => $creditApplied,
                'refund_amount'         => $refundAmount,
                'reason'                => $data['reason'],
            ]);

            $stockService = app(StockService::class);
            foreach ($lines as $line) {
                $line['supplier_return_id'] = $supReturn->id;
                SupplierReturnItem::create($line);
                $stockService->decrease(
                    $line['product_id'],
                    $line['quantity'],
                    'OUT',
                    "Retour fournisseur {$reference} ({$lockedPurchase->reference})",
                    'supplier_return',
                    $supReturn->id,
                    $user->id
                );
            }

            $lockedPurchase->balance_due = max(0, (int) $lockedPurchase->balance_due - $creditApplied);
            $lockedPurchase->save();

            AuditService::log(
                'purchase.return_created',
                "Retour fournisseur {$reference} sur {$lockedPurchase->reference} ({$totalAmount} FCFA)",
                $supReturn
            );

            return $supReturn;
        });
    }
}
