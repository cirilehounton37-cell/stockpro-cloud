<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockLoss;
use App\Services\AuditService;
use App\Services\StockService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockLossController extends Controller
{
    public function index(Request $request): View
    {
        $query = StockLoss::with(['product:id,designation,reference,unit', 'user:id,name']);

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('loss_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('loss_date', '<=', $request->input('date_to'));
        }

        $losses = $query->orderByDesc('loss_date')->orderByDesc('id')->paginate(20)->appends($request->except('page'));
        $totalLossValue = (int) StockLoss::when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('loss_date', '>=', $request->input('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('loss_date', '<=', $request->input('date_to')))
            ->sum('loss_value');

        $products = Product::where('stock_quantity', '>', 0)->orderBy('designation')->get(['id', 'designation', 'reference', 'stock_quantity', 'purchase_price', 'unit']);
        $types = StockLoss::TYPES;

        return view('losses.index', compact('losses', 'totalLossValue', 'products', 'types'));
    }

    public function store(Request $request, StockService $stockService): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'type'       => ['required', 'string', Rule::in(array_keys(StockLoss::TYPES))],
            'quantity'   => ['required', 'integer', 'min:1'],
            'loss_date'  => ['required', 'date'],
            'reason'     => ['required', 'string', 'max:255'],
        ]);

        try {
            $loss = DB::transaction(function () use ($data, $stockService): StockLoss {
                $product = Product::lockForUpdate()->findOrFail($data['product_id']);
                $qty = (int) $data['quantity'];

                if ($product->stock_quantity < $qty) {
                    throw new \Exception("Stock insuffisant pour déclarer une perte de {$qty} {$product->unit} sur {$product->designation} (disponible : {$product->stock_quantity}).");
                }

                $unitCost = (int) $product->purchase_price;
                $lossValue = $qty * $unitCost;

                $loss = StockLoss::create([
                    'product_id' => $product->id,
                    'user_id'    => Auth::id(),
                    'type'       => $data['type'],
                    'quantity'   => $qty,
                    'unit_cost'  => $unitCost,
                    'loss_value' => $lossValue,
                    'reason'     => $data['reason'],
                    'loss_date'  => $data['loss_date'],
                ]);

                $typeLabel = StockLoss::TYPES[$data['type']] ?? $data['type'];
                $stockService->decrease(
                    $product->id,
                    $qty,
                    'OUT',
                    "{$typeLabel} : {$data['reason']}",
                    'loss',
                    $loss->id,
                    Auth::id()
                );

                return $loss;
            });

            AuditService::log(
                'stock.loss_recorded',
                "Perte déclarée ({$loss->quantity} unités, {$loss->loss_value} FCFA) : {$loss->reason}",
                $loss
            );
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('losses.index')->with('success', 'Perte enregistrée : stock mis à jour et coût comptabilisé.');
    }
}
