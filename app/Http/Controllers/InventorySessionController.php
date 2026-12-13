<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventorySession;
use App\Models\Product;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\StockService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventorySessionController extends Controller
{
    public function index(): View
    {
        $sessions = InventorySession::with(['creator:id,name', 'validator:id,name', 'category:id,name'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->paginate(15);

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('inventory.index', compact('sessions', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('company_id', $companyId)],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $products = Product::when(! empty($data['category_id']), fn ($q) => $q->where('category_id', $data['category_id']))
            ->orderBy('designation')
            ->get();

        if ($products->isEmpty()) {
            return back()->with('error', 'Aucun produit trouvé pour démarrer une feuille d\'inventaire.');
        }

        $session = DB::transaction(function () use ($data, $products): InventorySession {
            $year = date('Y');
            $last = InventorySession::where('reference', 'like', "INV-{$year}-%")
                ->orderBy('reference', 'desc')
                ->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('INV-%s-%04d', $year, $next);

            $session = InventorySession::create([
                'user_id'     => Auth::id(),
                'category_id' => $data['category_id'] ?? null,
                'reference'   => $reference,
                'status'      => 'draft',
                'notes'       => $data['notes'] ?? null,
            ]);

            foreach ($products as $product) {
                InventoryItem::create([
                    'inventory_session_id' => $session->id,
                    'product_id'           => $product->id,
                    'expected_quantity'    => (int) $product->stock_quantity,
                    'counted_quantity'     => (int) $product->stock_quantity,
                    'variance'             => 0,
                    'unit_cost'            => (int) $product->purchase_price,
                    'variance_value'       => 0,
                ]);
            }

            return $session;
        });

        AuditService::log('inventory.created', "Ouverture session d'inventaire {$session->reference}", $session);

        return redirect()->route('inventory.show', $session)->with('success', "Inventaire {$session->reference} créé ({$products->count()} produits).");
    }

    public function show(InventorySession $inventorySession): View
    {
        $inventorySession->load([
            'creator:id,name',
            'validator:id,name',
            'category:id,name',
            'items.product:id,designation,reference,barcode,unit,purchase_price',
        ]);

        $totalVarianceValue = (int) $inventorySession->items->sum('variance_value');
        $discrepanciesCount = $inventorySession->items->where('variance', '!=', 0)->count();

        return view('inventory.show', compact('inventorySession', 'totalVarianceValue', 'discrepanciesCount'));
    }

    public function updateCounts(Request $request, InventorySession $inventorySession): RedirectResponse
    {
        if ($inventorySession->status === 'completed') {
            return back()->with('error', 'Cet inventaire est déjà validé et clôturé.');
        }

        $data = $request->validate([
            'items'           => ['required', 'array'],
            'items.*.counted' => ['required', 'integer', 'min:0'],
            'items.*.reason'  => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($inventorySession->items as $item) {
            if (! isset($data['items'][$item->id])) {
                continue;
            }
            $counted = (int) $data['items'][$item->id]['counted'];
            $variance = $counted - (int) $item->expected_quantity;
            $item->update([
                'counted_quantity' => $counted,
                'variance'         => $variance,
                'variance_value'   => $variance * (int) $item->unit_cost,
                'reason'           => $data['items'][$item->id]['reason'] ?? $item->reason,
            ]);
        }

        return back()->with('success', 'Comptage enregistré. Vérifiez les écarts avant de valider l\'inventaire.');
    }

    public function finalize(Request $request, InventorySession $inventorySession, StockService $stockService): RedirectResponse
    {
        if ($inventorySession->status === 'completed') {
            return back()->with('error', 'Cet inventaire a déjà été validé.');
        }

        // Sauvegarde préalable si des valeurs ont été envoyées en même temps que le bouton valider
        if ($request->has('items')) {
            $this->updateCounts($request, $inventorySession);
            $inventorySession->refresh();
        }

        $adjustedCount = 0;

        DB::transaction(function () use ($inventorySession, $stockService, &$adjustedCount): void {
            $locked = InventorySession::lockForUpdate()->with('items')->findOrFail($inventorySession->id);
            if ($locked->status === 'completed') {
                return;
            }

            foreach ($locked->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if (! $product) {
                    continue;
                }
                $expectedNow = (int) $product->stock_quantity;
                $counted = (int) $item->counted_quantity;
                $variance = $counted - $expectedNow;

                $item->update([
                    'expected_quantity' => $expectedNow,
                    'variance'          => $variance,
                    'variance_value'    => $variance * (int) $item->unit_cost,
                ]);

                if ($variance !== 0) {
                    $motif = 'Inventaire ' . $locked->reference . ($item->reason ? " ({$item->reason})" : '');
                    $stockService->adjust($product->id, $counted, $motif, Auth::id());
                    $adjustedCount++;
                }
            }

            $locked->update([
                'status'       => 'completed',
                'validated_by' => Auth::id(),
                'completed_at' => now(),
            ]);
        });

        AuditService::log(
            'inventory.completed',
            "Validation de l'inventaire {$inventorySession->reference} ({$adjustedCount} produit(s) ajusté(s))",
            $inventorySession
        );

        return redirect()->route('inventory.show', $inventorySession)
            ->with('success', "Inventaire {$inventorySession->reference} validé : {$adjustedCount} produit(s) corrigé(s) en stock.");
    }

    public function pdf(InventorySession $inventorySession, DocumentService $docs)
    {
        $inventorySession->load(['creator:id,name', 'validator:id,name', 'category:id,name', 'items.product']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.inventory-session', compact('inventorySession', 'company'))
            ->setPaper('a4')
            ->stream("inventaire-{$inventorySession->reference}.pdf");
    }
}
