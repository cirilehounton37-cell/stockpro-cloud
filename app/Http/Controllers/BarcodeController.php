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
     * Génère un PDF d'étiquettes code-barres (format A4 ou rouleau thermique 58mm).
     */
    public function labels(Request $request, Product $product)
    {
        $count = max(1, min(60, (int) $request->query('count', 12)));
        $format = $request->query('format') === 'thermal' ? 'thermal' : 'a4';
        $code = trim((string) ($product->barcode ?: $product->reference ?: ('PRD-' . $product->id)));
        $type = $product->barcode_type ?: $this->barcodeService->validateAndDetect($code)['type'];

        $labels = array_fill(0, $count, [
            'product' => $product,
            'code'    => $code,
            'type'    => $type,
            'uri'     => $this->barcodeService->renderSvgDataUri($code, $type, 2, 46),
        ]);

        return Pdf::loadView('documents.product-labels', [
            'title'  => $product->designation,
            'labels' => $labels,
            'format' => $format,
        ])
            ->setPaper($format === 'thermal' ? [0, 0, 164.4, 226.8] : 'a4')
            ->stream('etiquettes-' . ($product->reference ?: $product->id) . '.pdf');
    }

    /**
     * Impression en lot d'étiquettes pour plusieurs produits sélectionnés.
     */
    public function batchLabels(Request $request)
    {
        $rawIds = $request->input('product_ids', []);
        if (is_string($rawIds)) {
            $rawIds = array_filter(explode(',', $rawIds));
        }

        $ids = collect($rawIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        abort_if($ids->isEmpty(), 422, 'Sélectionnez au moins un produit pour imprimer des étiquettes.');

        $perProduct = max(1, min(20, (int) $request->input('count', 3)));
        $format = $request->input('format') === 'thermal' ? 'thermal' : 'a4';

        $products = Product::whereIn('id', $ids)->orderBy('designation')->get();
        abort_if($products->isEmpty(), 404, 'Aucun produit valide trouvé.');

        $labels = [];
        foreach ($products as $product) {
            $code = trim((string) ($product->barcode ?: $product->reference ?: ('PRD-' . $product->id)));
            $type = $product->barcode_type ?: $this->barcodeService->validateAndDetect($code)['type'];
            $uri = $this->barcodeService->renderSvgDataUri($code, $type, 2, 46);
            for ($i = 0; $i < $perProduct; $i++) {
                $labels[] = [
                    'product' => $product,
                    'code'    => $code,
                    'type'    => $type,
                    'uri'     => $uri,
                ];
            }
        }

        return Pdf::loadView('documents.product-labels', [
            'title'  => 'Lot de ' . $products->count() . ' produit(s)',
            'labels' => $labels,
            'format' => $format,
        ])
            ->setPaper($format === 'thermal' ? [0, 0, 164.4, 226.8] : 'a4')
            ->stream('etiquettes-lot-' . now()->format('Ymd-His') . '.pdf');
    }
}
