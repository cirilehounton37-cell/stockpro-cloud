<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    private const LEGACY_PAYMENT_METHODS = [
        'especes'  => 'cash',
        'virement' => 'bank_transfer',
    ];

    public function createSale(array $data, User $user): Sale
    {
        return DB::transaction(function () use ($data, $user) {
            // 1. Vérifier le stock et calculer les lignes (en entiers FCFA)
            $grossTotal = 0;
            $itemsData = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                $quantity = (int) $item['quantity'];
                if ($quantity < 1) {
                    throw new \Exception("La quantité doit être au moins 1 pour {$product->designation}.");
                }
                if ($product->stock_quantity < $quantity) {
                    throw new \Exception("Stock insuffisant pour {$product->designation} (stock disponible : {$product->stock_quantity}).");
                }

                $unitPrice = (int) $product->sale_price;
                $discount = (int) ($item['discount'] ?? 0);
                $subtotal = ($unitPrice * $quantity) - $discount;

                if ($subtotal < 0) {
                    throw new \Exception("La remise dépasse le montant de la ligne pour {$product->designation}.");
                }

                $grossTotal += $subtotal;
                $itemsData[] = [
                    'product_id'     => $product->id,
                    'quantity'       => $quantity,
                    'unit_price'     => $unitPrice,
                    'discount'       => $discount,
                    'purchase_price' => (int) $product->purchase_price,
                    'subtotal'       => $subtotal,
                ];
            }

            $globalDiscount = (int) ($data['global_discount'] ?? 0);
            if ($globalDiscount < 0 || $globalDiscount > $grossTotal) {
                throw new \Exception("La réduction commerciale globale ({$globalDiscount} FCFA) dépasse le total brut ({$grossTotal} FCFA).");
            }

            $totalAmount = $grossTotal - $globalDiscount;

            // Calcul paiement et monnaie à rendre
            $amountTendered = isset($data['amount_tendered']) && $data['amount_tendered'] !== ''
                ? (int) $data['amount_tendered']
                : null;

            if ($amountTendered !== null) {
                $amountPaid = min($amountTendered, $totalAmount);
                $changeDue = max(0, $amountTendered - $totalAmount);
            } else {
                $amountPaid = (int) ($data['amount_paid'] ?? 0);
                if ($amountPaid > $totalAmount) {
                    throw new \Exception("Le montant payé ({$amountPaid} FCFA) dépasse le total de la vente ({$totalAmount} FCFA).");
                }
                $amountTendered = $amountPaid;
                $changeDue = 0;
            }

            $balanceDue = max(0, $totalAmount - $amountPaid);

            if ($balanceDue > 0 && empty($data['client_id'])) {
                throw new \Exception('Veuillez sélectionner un client lorsqu\'il reste un montant à payer à crédit.');
            }

            // 2. Numéro de facture unique par entreprise : FAC-AAAA-0001
            $year = date('Y');
            $last = Sale::where('invoice_number', 'like', "FAC-{$year}-%")
                ->lockForUpdate()
                ->orderBy('invoice_number', 'desc')
                ->value('invoice_number');
            $nextNumber = $last ? ((int) substr($last, -4)) + 1 : 1;
            $invoiceNumber = sprintf('FAC-%s-%04d', $year, $nextNumber);

            $openSessionId = CashSession::where('status', 'open')
                ->latest('opened_at')
                ->value('id');

            // 3. Créer la vente
            $sale = Sale::create([
                'invoice_number'  => $invoiceNumber,
                'status'          => 'completed',
                'total_amount'    => $totalAmount,
                'global_discount' => $globalDiscount,
                'amount_paid'     => $amountPaid,
                'amount_tendered' => $amountTendered,
                'change_due'      => $changeDue,
                'balance_due'     => $balanceDue,
                'due_date'        => $balanceDue > 0 ? ($data['due_date'] ?? null) : null,
                'client_id'       => $data['client_id'] ?? null,
                'user_id'         => $user->id,
                'cash_session_id' => $openSessionId,
            ]);

            // 4. Créer les lignes et décrémenter le stock atomiquement
            $stockService = app(StockService::class);

            foreach ($itemsData as $itemData) {
                $itemData['sale_id'] = $sale->id;
                SaleItem::create($itemData);

                $stockService->decrease(
                    $itemData['product_id'],
                    $itemData['quantity'],
                    'OUT',
                    'Vente ' . $invoiceNumber,
                    'sale',
                    $sale->id,
                    $user->id
                );
            }

            // 5. Enregistrer le paiement s'il y a un montant encaissé
            if ($amountPaid > 0) {
                $rawMethod = (string) ($data['payment_method'] ?? 'cash');
                $method = self::LEGACY_PAYMENT_METHODS[$rawMethod] ?? $rawMethod;

                Payment::create([
                    'user_id'               => $user->id,
                    'cash_session_id'       => $openSessionId,
                    'payable_id'            => $sale->id,
                    'payable_type'          => Sale::class,
                    'method'                => $method,
                    'amount'                => $amountPaid,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'paid_at'               => Carbon::now(),
                ]);
            }

            AuditService::log(
                'sale.created',
                "Vente {$invoiceNumber} enregistrée ({$totalAmount} FCFA)",
                $sale,
                ['total_amount' => $totalAmount, 'amount_paid' => $amountPaid, 'balance_due' => $balanceDue]
            );

            return $sale;
        });
    }

    public function cancelSale(Sale $sale, User $user): void
    {
        DB::transaction(function () use ($sale, $user) {
            $locked = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($locked->status === 'cancelled') {
                throw new \Exception('Cette vente a déjà été annulée.');
            }

            $locked->status = 'cancelled';
            $locked->cancelled_at = Carbon::now();
            $refundAmount = (int) $locked->amount_paid;
            $locked->balance_due = 0;
            $locked->save();

            if ($refundAmount > 0) {
                $openSessionId = CashSession::where('status', 'open')->latest('opened_at')->value('id');
                $firstMethod = $locked->payments()->value('method') ?: 'cash';
                Payment::create([
                    'user_id'               => $user->id,
                    'cash_session_id'       => $openSessionId,
                    'payable_id'            => $locked->id,
                    'payable_type'          => Sale::class,
                    'method'                => $firstMethod,
                    'amount'                => -$refundAmount,
                    'transaction_reference' => 'Remboursement annulation ' . $locked->invoice_number,
                    'paid_at'               => Carbon::now(),
                ]);
            }

            $stockService = app(StockService::class);

            foreach ($locked->items as $item) {
                $stockService->increase(
                    $item->product_id,
                    $item->quantity,
                    'IN',
                    'Annulation ' . $locked->invoice_number,
                    'sale',
                    $locked->id,
                    $user->id
                );
            }

            AuditService::log(
                'sale.cancelled',
                "Annulation de la vente {$locked->invoice_number}",
                $locked
            );
        });
    }
}
