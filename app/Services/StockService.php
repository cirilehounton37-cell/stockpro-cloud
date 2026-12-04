<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Diminue le stock d'un produit et enregistre le mouvement (type OUT).
     * Le paramètre $type est conservé pour compatibilité mais ignoré :
     * la table n'accepte que IN, OUT et ADJUST.
     */
    public function decrease(int $productId, int $quantity, string $type, string $motif, string $referenceType, int $referenceId, int $userId): void
    {
        $this->move($productId, -$quantity, 'OUT', $motif, $referenceType, $referenceId, $userId);
    }

    /**
     * Augmente le stock d'un produit et enregistre le mouvement (type IN).
     */
    public function increase(int $productId, int $quantity, string $type, string $motif, string $referenceType, int $referenceId, int $userId): void
    {
        $this->move($productId, $quantity, 'IN', $motif, $referenceType, $referenceId, $userId);
    }

    /**
     * Inventaire : fixe le stock d'un produit à la quantité comptée
     * et enregistre un mouvement de type ADJUST.
     */
    public function adjust(int $productId, int $newQuantity, string $reason, int $userId): void
    {
        DB::transaction(function () use ($productId, $newQuantity, $reason, $userId) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            $before = (int) $product->stock_quantity;

            if ($before === $newQuantity) {
                throw new \Exception("Le stock de {$product->designation} est déjà de {$before}. Aucune correction nécessaire.");
            }

            $product->stock_quantity = $newQuantity;
            $product->save();

            $movement = new StockMovement();
            $movement->forceFill([
                'product_id'      => $productId,
                'user_id'         => $userId,
                'type'            => 'ADJUST',
                'quantity'        => abs($newQuantity - $before),
                'reason'          => $reason,
                'reference_type'  => 'adjustment',
                'reference_id'    => 0,
                'quantity_before' => $before,
                'quantity_after'  => $newQuantity,
            ])->save();
        });
    }

    private function move(int $productId, int $delta, string $movementType, string $reason, string $referenceType, int $referenceId, int $userId): void
    {
        DB::transaction(function () use ($productId, $delta, $movementType, $reason, $referenceType, $referenceId, $userId) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            $before = (int) $product->stock_quantity;
            $after = $before + $delta;

            $product->stock_quantity = $after;
            $product->save();

            $movement = new StockMovement();
            $movement->forceFill([
                'product_id'      => $productId,
                'user_id'         => $userId,
                'type'            => $movementType,
                'quantity'        => abs($delta),
                'reason'          => $reason,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'quantity_before' => $before,
                'quantity_after'  => $after,
            ])->save();
        });
    }
}