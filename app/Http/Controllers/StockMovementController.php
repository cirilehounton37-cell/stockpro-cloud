<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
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

class StockMovementController extends Controller
{
    /**
     * Historique des mouvements de stock.
     */
    public function index(Request $request): View
    {
        $query = DB::table('stock_movements as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.company_id', TenantContext::id())
            ->select('m.*', 'p.designation as product_name', 'p.unit as product_unit', 'u.name as user_name');

        if ($request->filled('product_id')) {
            $query->where('m.product_id', $request->input('product_id'));
        }
        if ($request->filled('type')) {
            $query->where('m.type', $request->input('type'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('m.created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('m.created_at', '<=', $request->input('date_to'));
        }

        $movements = $query->orderByDesc('m.created_at')
            ->orderByDesc('m.id')
            ->paginate(20)
            ->appends($request->except('page'));

        $products = Product::withTrashed()->orderBy('designation')->get(['id', 'designation']);

        $valuation = [
            'total_products' => Product::count(),
            'total_units'    => (int) Product::sum('stock_quantity'),
            'cost_value'     => (int) Product::selectRaw('COALESCE(SUM(stock_quantity * purchase_price), 0) as v')->value('v'),
            'sale_value'     => (int) Product::selectRaw('COALESCE(SUM(stock_quantity * sale_price), 0) as v')->value('v'),
        ];

        return view('stock.index', compact('movements', 'products', 'valuation'));
    }

    /**
     * Formulaire d'inventaire (correction du stock).
     */
    public function adjustForm(): View
    {
        $products = Product::orderBy('designation')
            ->get()
            ->map(fn ($p) => [
                'id'          => $p->id,
                'designation' => $p->designation,
                'reference'   => $p->reference,
                'barcode'     => $p->barcode,
                'unit'        => $p->unit,
                'stock'       => (int) $p->stock_quantity,
            ])
            ->values()
            ->all();

        return view('stock.adjust', compact('products'));
    }

    /**
     * Enregistre une correction d'inventaire.
     */
    public function adjustStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id'   => ['required', Rule::exists('products', 'id')->where('company_id', TenantContext::id())],
            'new_quantity' => ['required', 'integer', 'min:0'],
            'reason'       => ['required', 'string', 'max:255'],
        ]);

        try {
            app(StockService::class)->adjust(
                (int) $data['product_id'],
                (int) $data['new_quantity'],
                $data['reason'],
                Auth::id()
            );

            $product = Product::find($data['product_id']);
            AuditService::log(
                'stock.adjusted',
                "Ajustement inventaire de {$product?->designation} vers {$data['new_quantity']} ({$data['reason']})",
                $product
            );
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('stock.index')->with('success', 'Inventaire enregistré, stock corrigé');
    }

    public function voucher(StockMovement $movement, DocumentService $docs)
    {
        $movement->load(['product', 'user']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.stock-voucher', compact('movement', 'company'))
            ->setPaper('a5')
            ->stream('bon-stock-' . $movement->id . '.pdf');
    }
}