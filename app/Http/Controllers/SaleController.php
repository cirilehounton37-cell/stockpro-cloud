<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\DocumentService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Sale::with(['seller', 'client', 'payments']);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('seller_id')) {
            $query->where('user_id', $request->input('seller_id'));
        }

        $sales = $query->orderByDesc('created_at')->paginate(15)->appends($request->except('page'));
        $sellers = User::where('company_id', TenantContext::id())->orderBy('name')->get(['id', 'name']);
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('sales.index', compact('sales', 'sellers', 'methodLabels'));
    }

    public function create(): View
    {
        $products = Product::where('stock_quantity', '>', 0)
            ->orderBy('designation')
            ->get()
            ->map(fn ($p) => [
                'id'                   => $p->id,
                'designation'          => $p->designation,
                'reference'            => $p->reference,
                'barcode'              => $p->barcode,
                'price'                => (int) $p->sale_price,
                'stock'                => (int) $p->stock_quantity,
                'unit'                 => $p->unit,
                'secondary_unit'       => $p->secondary_unit,
                'unit_conversion_rate' => max(1, (int) ($p->unit_conversion_rate ?? 1)),
            ])
            ->values()
            ->all();

        $clients = Client::orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'phone' => $c->phone,
            ])
            ->values()
            ->all();

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $idempotencyKey = (string) Str::uuid();

        return view('sales.create', compact('products', 'clients', 'paymentMethods', 'idempotencyKey'));
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $key = $validated['idempotency_key'] ?? null;
        if ($key) {
            $cacheKey = 'sale_idem_' . TenantContext::id() . '_' . $key;
            if (! Cache::add($cacheKey, true, 300)) {
                return redirect()->route('sales.index')
                    ->with('error', 'Cette vente a déjà été soumise (double enregistrement bloqué).');
            }
        }

        try {
            $sale = app(SaleService::class)->createSale($validated, Auth::user());
        } catch (\Exception $e) {
            if ($key) {
                Cache::forget('sale_idem_' . TenantContext::id() . '_' . $key);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Vente enregistrée avec succès');
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items.product', 'payments', 'client', 'seller']);
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('sales.show', compact('sale', 'methodLabels'));
    }

    public function receipt(Sale $sale, DocumentService $docs)
    {
        $sale->load(['items.product', 'payments', 'client', 'seller', 'company']);

        $company = $docs->companyHeader();
        $labels = $docs->methodLabels();

        $payment = $sale->payments->first();
        $methodLabel = $payment
            ? ($labels[$payment->method] ?? $payment->method)
            : ($sale->balance_due > 0 ? 'Crédit' : '-');

        return Pdf::loadView('sales.receipt', compact('sale', 'company', 'methodLabel'))
            ->setPaper('a5')
            ->stream('recu-' . $sale->invoice_number . '.pdf');
    }

    public function invoice(Sale $sale, DocumentService $docs)
    {
        $sale->load(['items.product', 'payments', 'client', 'seller']);
        $company = $docs->companyHeader();
        $labels = $docs->methodLabels();

        $payment = $sale->payments->first();
        $methodLabel = $payment
            ? ($labels[$payment->method] ?? $payment->method)
            : ($sale->balance_due > 0 ? 'Crédit' : '—');

        return Pdf::loadView('documents.sale-invoice', compact('sale', 'company', 'methodLabel'))
            ->setPaper('a4')
            ->stream('facture-' . $sale->invoice_number . '.pdf');
    }

    public function cancel(Sale $sale): RedirectResponse
    {
        try {
            app(SaleService::class)->cancelSale($sale, Auth::user());
        } catch (\Exception $e) {
            return redirect()->route('sales.show', $sale)->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Vente annulée');
    }

    private function setting(string $key, string $field, string $default = ''): string
    {
        $raw = Setting::where('key', $key)->value('value');

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return (string) (is_array($raw) ? ($raw[$field] ?? $default) : ($raw ?? $default));
    }
}
