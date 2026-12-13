<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductStore;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Store;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index(): View
    {
        $this->ensurePrincipalStoreSynced();

        $stores = Store::withCount('stocks')->orderByDesc('is_default')->orderBy('name')->get();
        $products = Product::orderBy('designation')->get(['id', 'designation', 'reference', 'stock_quantity', 'unit']);
        $storeStocks = ProductStore::with(['store:id,name', 'product:id,designation,unit'])
            ->where('quantity', '>', 0)
            ->orderBy('store_id')
            ->get();

        $transfers = StockTransfer::with(['fromStore:id,name', 'toStore:id,name', 'user:id,name', 'items.product:id,designation'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return view('stores.index', compact('stores', 'products', 'storeStocks', 'transfers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePrincipalStoreSynced();

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'code'    => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:50'],
        ]);

        $store = Store::create([
            'name'       => $data['name'],
            'code'       => $data['code'] ?? null,
            'address'    => $data['address'] ?? null,
            'phone'      => $data['phone'] ?? null,
            'is_default' => false,
            'is_active'  => true,
        ]);

        AuditService::log('store.created', "Création du magasin/entrepôt {$store->name}", $store);

        return redirect()->route('stores.index')->with('success', "Magasin « {$store->name} » créé.");
    }

    public function transfer(Request $request): RedirectResponse
    {
        $this->ensurePrincipalStoreSynced();
        $companyId = TenantContext::id();

        $data = $request->validate([
            'from_store_id' => ['required', Rule::exists('stores', 'id')->where('company_id', $companyId)],
            'to_store_id'   => ['required', 'different:from_store_id', Rule::exists('stores', 'id')->where('company_id', $companyId)],
            'product_id'    => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'quantity'      => ['required', 'integer', 'min:1'],
            'notes'         => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $transfer = DB::transaction(function () use ($data): StockTransfer {
                $fromStore = Store::findOrFail($data['from_store_id']);
                $toStore = Store::findOrFail($data['to_store_id']);
                $product = Product::lockForUpdate()->findOrFail($data['product_id']);
                $qty = (int) $data['quantity'];

                $sourceStock = ProductStore::firstOrCreate(
                    ['store_id' => $fromStore->id, 'product_id' => $product->id],
                    ['quantity' => $fromStore->is_default ? (int) $product->stock_quantity : 0]
                );

                if ($sourceStock->quantity < $qty) {
                    throw new \Exception("Stock insuffisant dans « {$fromStore->name} » pour {$product->designation} (disponible : {$sourceStock->quantity}).");
                }

                $destStock = ProductStore::firstOrCreate(
                    ['store_id' => $toStore->id, 'product_id' => $product->id],
                    ['quantity' => 0]
                );

                $sourceStock->decrement('quantity', $qty);
                $destStock->increment('quantity', $qty);

                $year = date('Y');
                $last = StockTransfer::where('reference', 'like', "TRF-{$year}-%")->lockForUpdate()->orderBy('reference', 'desc')->value('reference');
                $next = $last ? ((int) substr($last, -4)) + 1 : 1;
                $reference = sprintf('TRF-%s-%04d', $year, $next);

                $transfer = StockTransfer::create([
                    'from_store_id' => $fromStore->id,
                    'to_store_id'   => $toStore->id,
                    'user_id'       => Auth::id(),
                    'reference'     => $reference,
                    'status'        => 'completed',
                    'notes'         => $data['notes'] ?? null,
                ]);

                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id'        => $product->id,
                    'quantity'          => $qty,
                ]);

                $movement = new StockMovement();
                $movement->forceFill([
                    'product_id'      => $product->id,
                    'user_id'         => Auth::id(),
                    'type'            => 'ADJUST',
                    'quantity'        => $qty,
                    'reason'          => "Transfert {$reference} : {$fromStore->name} -> {$toStore->name}",
                    'reference_type'  => 'transfer',
                    'reference_id'    => $transfer->id,
                    'quantity_before' => (int) $product->stock_quantity,
                    'quantity_after'  => (int) $product->stock_quantity,
                ])->save();

                return $transfer;
            });

            AuditService::log('stock.transferred', "Transfert {$transfer->reference} effectué", $transfer);
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('stores.index')->with('success', "Transfert {$transfer->reference} effectué entre magasins.");
    }

    public function transferPdf(StockTransfer $stockTransfer, DocumentService $docs)
    {
        $stockTransfer->load(['fromStore', 'toStore', 'user', 'items.product']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.stock-transfer', compact('stockTransfer', 'company'))
            ->setPaper('a4')
            ->stream("bon-transfert-{$stockTransfer->reference}.pdf");
    }

    private function ensurePrincipalStoreSynced(): Store
    {
        $principal = Store::where('is_default', true)->first();
        if (! $principal) {
            $principal = Store::create([
                'name'       => 'Magasin Principal',
                'code'       => 'MAG-01',
                'is_default' => true,
                'is_active'  => true,
            ]);
        }

        foreach (Product::get(['id', 'stock_quantity']) as $product) {
            $allocatedOthers = (int) ProductStore::where('product_id', $product->id)
                ->where('store_id', '!=', $principal->id)
                ->sum('quantity');
            $principalQty = max(0, (int) $product->stock_quantity - $allocatedOthers);
            ProductStore::updateOrCreate(
                ['store_id' => $principal->id, 'product_id' => $product->id],
                ['quantity' => $principalQty]
            );
        }

        return $principal;
    }
}
