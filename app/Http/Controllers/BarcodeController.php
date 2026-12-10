<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\BarcodeService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    public function __construct(
        private readonly BarcodeService $barcodeService,
    ) {}

    /**
     * Recherche rapide d'un produit par code-barres (ou référence) dans l'entreprise active.
     */
    public function lookup(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['found' => false, 'product' => null]);
        }

        $product = Product::where('barcode', $code)
            ->orWhereRaw('LOWER(reference) = ?', [mb_strtolower($code)])
            ->first();

        if (! $product) {
            return response()->json(['found' => false, 'code' => $code, 'product' => null]);
        }

        return response()->json([
            'found'   => true,
            'code'    => $code,
            'product' => [
                'id'                   => $product->id,
                'designation'          => $product->designation,
                'brand'                => $product->brand,
                'reference'            => $product->reference,
                'barcode'              => $product->barcode,
                'barcode_type'         => $product->barcode_type,
                'sale_price'           => (int) $product->sale_price,
                'purchase_price'       => (int) $product->purchase_price,
                'stock_quantity'       => (int) $product->stock_quantity,
                'stock_alert'          => (int) $product->stock_alert,
                'unit'                 => $product->unit,
                'secondary_unit'       => $product->secondary_unit,
                'unit_conversion_rate' => max(1, (int) ($product->unit_conversion_rate ?? 1)),
                'show_url'             => route('products.show', $product),
                'edit_url'             => route('products.edit', $product),
            ],
        ]);
    }

    /**
     * Génère un code-barres EAN-13 interne unique pour l'entreprise active.
     */
    public function generate(): JsonResponse
    {
        $code = $this->barcodeService->generateInternalEan13((int) TenantContext::id());

        return response()->json([
            'barcode'      => $code,
            'barcode_type' => 'EAN13',
            'svg_data_uri' => $this->barcodeService->renderSvgDataUri($code, 'EAN13'),
        ]);
    }

    /**
     * Génère un PDF d'étiquettes code-barres (1 ou plusieurs étiquettes).
     */
    public function labels(Request $request, Product $product)
    {
        $count = max(1, min(60, (int) $request->query('count', 12)));
        $code = trim((string) ($product->barcode ?: $product->reference ?: ('PRD-' . $product->id)));
        $type = $product->barcode_type ?: $this->barcodeService->validateAndDetect($code)['type'];

        $barcodeDataUri = $this->barcodeService->renderSvgDataUri($code, $type, 2, 46);

        return Pdf::loadView('documents.product-labels', compact('product', 'count', 'code', 'type', 'barcodeDataUri'))
            ->setPaper('a4')
            ->stream('etiquettes-' . ($product->reference ?: $product->id) . '.pdf');
    }
}
