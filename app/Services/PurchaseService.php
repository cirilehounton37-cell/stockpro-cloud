<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    /**
     * Enregistre une réception de marchandise :
     * stock augmenté, prix d'achat mis à jour, dette fournisseur suivie.
     */
    public function createPurchase(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            // 1. Calculer les lignes et le total
            $grossTotal = 0;
            $lines = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                $quantity = (int) $item['quantity'];
                $unitCost = (int) $item['unit_cost'];

                if ($quantity < 1) {
                    throw new \Exception("La quantité doit être au moins 1 pour {$product->designation}.");
                }
                if ($unitCost < 0) {
                    throw new \Exception("Le prix d'achat de {$product->designation} ne peut pas être négatif.");
                }

                $subtotal = $quantity * $unitCost;
                $grossTotal += $subtotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity'   => $quantity,
                    'unit_cost'  => $unitCost,
                    'subtotal'   => $subtotal,
                ];
            }

            $discount = max(0, (int) ($data['discount'] ?? 0));
            if ($discount > $grossTotal) {
                throw new \Exception("La remise ({$discount} FCFA) dépasse le sous-total ({$grossTotal} FCFA).");
            }
            $total = max(0, $grossTotal - $discount);

            $amountPaid = (int) ($data['amount_paid'] ?? 0);
            if ($amountPaid > $total) {
                throw new \Exception("Le montant payé ({$amountPaid} FCFA) dépasse le total de l'achat ({$total} FCFA).");
            }
            $balanceDue = $total - $amountPaid;

            // 2. Référence unique : ACH-AAAA-0001
            $year = date('Y');
            $last = Purchase::where('reference', 'like', "ACH-{$year}-%")
                ->lockForUpdate()
                ->orderBy('reference', 'desc')
                ->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('ACH-%s-%04d', $year, $next);

            $status = (!empty($data['order_only']) || ($data['status'] ?? 'received') === 'ordered')
                ? 'ordered'
                : 'received';

            // 3. Créer l'achat ou le bon de commande
            $purchase = Purchase::create([
                'reference'      => $reference,
                'purchase_date'  => !empty($data['purchase_date']) ? $data['purchase_date'] : now()->toDateString(),
                'invoice_number' => !empty($data['invoice_number']) ? trim((string) $data['invoice_number']) : null,
                'supplier_id'    => $data['supplier_id'],
                'user_id'        => $user->id,
                'status'         => $status,
                'total_amount'   => $total,
                'discount'       => $discount,
                'amount_paid'    => $amountPaid,
                'balance_due'    => $balanceDue,
                'due_date'       => $balanceDue > 0 ? ($data['due_date'] ?? null) : null,
                'notes'          => !empty($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            // 4. Lignes, et entrée en stock uniquement si déjà réceptionné
            $stockService = app(StockService::class);

            foreach ($lines as $line) {
                $line['purchase_id'] = $purchase->id;
                PurchaseItem::create($line);

                if ($status === 'received') {
                    $stockService->increase(
                        $line['product_id'],
                        $line['quantity'],
                        'IN',
                        'Achat ' . $reference,
                        'purchase',
                        $purchase->id,
                        $user->id
                    );

                    // Le prix d'achat du produit devient celui de cette réception
                    Product::whereKey($line['product_id'])->update(['purchase_price' => $line['unit_cost']]);
                }
            }

            // 5. Paiement initial au fournisseur (s'il y en a un)
            if ($amountPaid > 0) {
                Payment::create([
                    'user_id'               => $user->id,
                    'payable_id'            => $purchase->id,
                    'payable_type'          => Purchase::class,
                    'method'                => $data['payment_method'] ?? 'cash',
                    'amount'                => $amountPaid,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'paid_at'               => Carbon::now(),
                ]);
            }

            AuditService::log(
                'purchase.created',
                "Approvisionnement {$reference} enregistré ({$total} FCFA)",
                $purchase,
                ['total_amount' => $total, 'amount_paid' => $amountPaid, 'balance_due' => $balanceDue]
            );

            return $purchase;
        });
    }

    /**
     * Annule un achat : retire les produits du stock.
     * Refusé si une partie de la marchandise a déjà été vendue.
     */
    public function cancelPurchase(Purchase $purchase, User $user): void
    {
        DB::transaction(function () use ($purchase, $user) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->status === 'cancelled') {
                throw new \Exception('Cet achat a déjà été annulé.');
            }

            $items = $purchase->items()->get();

            if ($purchase->status === 'received') {
                // Vérifier que le stock permet de retirer la marchandise reçue
                foreach ($items as $item) {
                    $product = Product::withTrashed()->lockForUpdate()->findOrFail($item->product_id);

                    if ($product->stock_quantity < $item->quantity) {
                        throw new \Exception(
                            "Impossible d'annuler : le stock de {$product->designation} ({$product->stock_quantity}) est inférieur "
                            . "à la quantité reçue ({$item->quantity}). Une partie a déjà été vendue."
                        );
                    }
                }

                $stockService = app(StockService::class);

                foreach ($items as $item) {
                    $stockService->decrease(
                        $item->product_id,
                        $item->quantity,
                        'OUT',
                        'Annulation ' . $purchase->reference,
                        'purchase',
                        $purchase->id,
                        $user->id
                    );
                }
            }

            $purchase->status = 'cancelled';
            $purchase->cancelled_at = Carbon::now();
            $purchase->save();

            AuditService::log(
                'purchase.cancelled',
                "Annulation de l'achat {$purchase->reference}",
                $purchase
            );
        });
    }

    /**
     * Réceptionne un bon de commande en attente et entre les produits en stock.
     */
    public function receivePurchase(Purchase $purchase, User $user): Purchase
    {
        return DB::transaction(function () use ($purchase, $user) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->status !== 'ordered') {
                throw new \Exception('Seul un bon de commande en attente peut être réceptionné.');
            }

            $stockService = app(StockService::class);
            $items = $purchase->items()->get();

            foreach ($items as $item) {
                $stockService->increase(
                    $item->product_id,
                    $item->quantity,
                    'IN',
                    'Réception ' . $purchase->reference,
                    'purchase',
                    $purchase->id,
                    $user->id
                );

                Product::whereKey($item->product_id)->update(['purchase_price' => $item->unit_cost]);
            }

            $purchase->status = 'received';
            $purchase->save();

            AuditService::log(
                'purchase.received',
                "Réception des marchandises pour le bon de commande {$purchase->reference}",
                $purchase
            );

            return $purchase;
        });
    }
}