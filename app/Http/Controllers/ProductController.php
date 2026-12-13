<?php

namespace App\Http\Controllers;

use App\Exports\ArrayReportExport;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductStore;
use App\Models\Store;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\BarcodeService;
use App\Support\BusinessSectorCatalog;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    private const SORTABLE = [
        'designation'    => 'designation',
        'purchase_price' => 'purchase_price',
        'sale_price'     => 'sale_price',
        'stock_quantity' => 'stock_quantity',
        'created_at'     => 'created_at',
    ];

    /**
     * Liste des produits avec recherche, filtres et tri.
     */
    public function index(Request $request): View
    {
        $query = Product::query();

        if ($request->boolean('archived')) {
            $query = $query->withTrashed();
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('designation', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($supplierId = $request->input('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($stock = $request->input('stock')) {
            if ($stock === 'in_stock') {
                $query->where('stock_quantity', '>', 0);
            } elseif ($stock === 'low_stock') {
                $query->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'stock_alert');
            } elseif ($stock === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }

        $sortKey = (string) $request->input('sort', 'designation');
        $sortColumn = self::SORTABLE[$sortKey] ?? 'designation';
        $direction = $request->input('dir') === 'desc' ? 'desc' : 'asc';

        $products = $query->with(['category', 'supplier'])
            ->orderBy($sortColumn, $direction)
            ->paginate(15)
            ->appends($request->except('page'));

        $shared = $this->productFormSharedData();

        return view('products.index', array_merge(
            compact('products', 'sortKey', 'direction'),
            $shared
        ));
    }

    /**
     * Formulaire de création d'un produit.
     */
    public function create(): View
    {
        return view('products.create', $this->productFormSharedData());
    }

    /**
     * Enregistre un nouveau produit.
     */
    public function store(ProductRequest $request, BarcodeService $barcodes): RedirectResponse
    {
        $data = $request->validated();
        unset($data['remove_photo']);
        $data = $this->prepareBarcodeAndUnits($data, $barcodes);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('products/' . TenantContext::id(), 'public');
        }

        $product = Product::create($data);
        $this->syncDefaultStoreStock($product);

        AuditService::log('product.created', "Ajout du produit {$product->designation}", $product);

        return redirect()->route('products.index')->with('success', 'Produit créé avec succès');
    }

    /**
     * Fiche détaillée d'un produit et historique des mouvements de stock.
     */
    public function show(Product $product, BarcodeService $barcodes): View
    {
        $product->load(['category', 'supplier', 'store']);
        $movements = $product->stockMovements()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        $labelCode = trim((string) ($product->barcode ?: $product->reference ?: ''));
        $barcodeSvg = $labelCode !== ''
            ? $barcodes->renderSvgDataUri($labelCode, $product->barcode_type, 2, 46)
            : null;

        return view('products.show', array_merge(
            compact('product', 'movements', 'barcodeSvg'),
            $this->productFormSharedData()
        ));
    }

    /**
     * Formulaire de modification d'un produit.
     */
    public function edit(Product $product): View
    {
        return view('products.edit', array_merge(
            ['product' => $product],
            $this->productFormSharedData()
        ));
    }

    /**
     * Met à jour un produit.
     */
    public function update(ProductRequest $request, Product $product, BarcodeService $barcodes): RedirectResponse
    {
        $data = $request->validated();
        $removePhoto = ! empty($data['remove_photo']);
        unset($data['remove_photo']);
        $data = $this->prepareBarcodeAndUnits($data, $barcodes);

        if ($request->hasFile('photo')) {
            if ($product->photo_path && Storage::disk('public')->exists($product->photo_path)) {
                Storage::disk('public')->delete($product->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('products/' . TenantContext::id(), 'public');
        } elseif ($removePhoto) {
            if ($product->photo_path && Storage::disk('public')->exists($product->photo_path)) {
                Storage::disk('public')->delete($product->photo_path);
            }
            $data['photo_path'] = null;
        }

        $product->update($data);
        $this->syncDefaultStoreStock($product);

        AuditService::log('product.updated', "Modification du produit {$product->designation}", $product);

        if ($request->input('_edit_return_to') === 'index') {
            return redirect()->route('products.index')->with('success', 'Produit mis à jour');
        }

        return redirect()->route('products.show', $product)->with('success', 'Produit mis à jour');
    }

    /**
     * Données partagées par le catalogue et les formulaires produit (page ou tiroir latéral).
     */
    private function productFormSharedData(): array
    {
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $stores = Store::where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'is_default']);
        $subcategories = Product::query()
            ->whereNotNull('subcategory')
            ->where('subcategory', '!=', '')
            ->distinct()
            ->orderBy('subcategory')
            ->pluck('subcategory');
        $subcategoriesByCategory = Product::query()
            ->whereNotNull('category_id')
            ->whereNotNull('subcategory')
            ->where('subcategory', '!=', '')
            ->select('category_id', 'subcategory')
            ->distinct()
            ->orderBy('subcategory')
            ->get()
            ->groupBy('category_id')
            ->map(fn ($rows) => $rows->pluck('subcategory')->values()->all())
            ->all();
        $brands = Product::query()
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');
        $units = $this->companyUnits();
        $barcodeFormats = BarcodeService::FORMATS;
        $defaultAlert = (int) (Company::find(TenantContext::id())?->default_stock_alert ?? 5);

        return compact('categories', 'suppliers', 'stores', 'subcategories', 'subcategoriesByCategory', 'brands', 'units', 'barcodeFormats', 'defaultAlert');
    }

    private function syncDefaultStoreStock(Product $product): void
    {
        if (! $product->store_id) {
            return;
        }

        ProductStore::updateOrCreate(
            [
                'company_id' => $product->company_id ?? TenantContext::id(),
                'store_id'   => $product->store_id,
                'product_id' => $product->id,
            ],
            [
                'quantity' => (int) $product->stock_quantity,
            ]
        );
    }

    private function prepareBarcodeAndUnits(array $data, BarcodeService $barcodes): array
    {
        $barcode = trim((string) ($data['barcode'] ?? ''));
        if ($barcode !== '') {
            $check = $barcodes->validateAndDetect($barcode, $data['barcode_type'] ?? 'AUTO');
            $data['barcode'] = $barcode;
            $data['barcode_type'] = $check['type'];
        } else {
            $data['barcode'] = null;
            $data['barcode_type'] = null;
        }

        $data['unit_conversion_rate'] = !empty($data['secondary_unit'])
            ? max(1, (int) ($data['unit_conversion_rate'] ?? 1))
            : 1;

        return $data;
    }

    private function companyUnits(): array
    {
        $company = Company::find(TenantContext::id());
        $prefs = is_array($company?->settings) ? $company->settings : [];
        $units = $prefs['units'] ?? [];

        return is_array($units) && count($units) > 0
            ? $units
            : BusinessSectorCatalog::suggestedUnitsForSector($company?->business_sector);
    }

    /**
     * Exporte le catalogue produits en Excel.
     */
    public function exportExcel()
    {
        $products = Product::with(['category:id,name', 'supplier:id,name'])
            ->orderBy('designation')
            ->get();

        $rows = $products->map(fn ($p) => [
            $p->designation,
            $p->brand ?? '',
            $p->category->name ?? '',
            $p->reference ?? '',
            $p->barcode ?? '',
            (int) $p->purchase_price,
            (int) $p->sale_price,
            (int) $p->sale_price - (int) $p->purchase_price,
            (int) $p->stock_quantity,
            (int) $p->stock_alert,
            $p->unit,
        ])->all();

        $export = new ArrayReportExport(
            ['Désignation', 'Marque', 'Catégorie', 'Référence', 'Code-barres', "Prix d'achat (FCFA)", 'Prix de vente (FCFA)', 'Marge unitaire (FCFA)', 'Stock', 'Seuil alerte', 'Unité'],
            $rows,
            'Produits'
        );

        return Excel::download($export, 'catalogue-produits-' . now()->format('Ymd') . '.xlsx');
    }

    /**
     * Archive (soft-delete) un produit.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        AuditService::log('product.archived', "Archivage du produit {$product->designation}", $product);

        return back()->with('success', 'Produit archivé');
    }

    /**
     * Restaure un produit archivé.
     */
    public function restore(string $id): RedirectResponse
    {
        $product = Product::withTrashed()->findOrFail($id);
        $product->restore();

        AuditService::log('product.restored', "Restauration du produit {$product->designation}", $product);

        return back()->with('success', 'Produit restauré');
    }
}
