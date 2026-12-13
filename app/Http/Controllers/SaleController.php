<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Setting;
use App\Models\User;
use App\Services\DocumentService;
use App\Services\ReturnService;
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
        $query = Sale::with(['seller', 'client', 'payments', 'items.product']);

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
        $shared = $this->salePosSharedData();

        return view('sales.index', array_merge(compact('sales', 'sellers', 'methodLabels'), $shared));
    }

    public function create(): View
    {
        return view('sales.create', $this->salePosSharedData());
    }

    private function salePosSharedData(): array
    {
        $products = Product::where('stock_quantity', '>', 0)
            ->orderBy('designation')
            ->get()
            ->map(fn ($p) => [
                'id'                   => $p->id,
                'category_id'          => $p->category_id,
                'designation'          => $p->designation,
                'reference'            => $p->reference,
                'barcode'              => $p->barcode,
                'price'                => (int) $p->sale_price,
                'stock'                => (int) $p->stock_quantity,
                'unit'                 => $p->unit,
                'secondary_unit'       => $p->secondary_unit,
                'unit_conversion_rate' => max(1, (int) ($p->unit_conversion_rate ?? 1)),
                'secondary_unit_price' => $p->secondary_unit_price ? (int) $p->secondary_unit_price : null,
            ])
            ->values()
            ->all();

        $today = now()->toDateString();
        $promotions = Promotion::where('is_active', true)
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->get(['id', 'name', 'product_id', 'category_id', 'discount_type', 'discount_value', 'min_quantity'])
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

        return compact('products', 'clients', 'paymentMethods', 'idempotencyKey', 'promotions');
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

        if ($request->input('_drawer') === 'sale_create') {
            return redirect()->route('sales.index')
                ->with('success', "Vente {$sale->invoice_number} enregistrée avec succès.")
                ->with('created_sale_id', $sale->id);
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Vente enregistrée avec succès');
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items.product', 'payments', 'client', 'seller', 'returns.items.product', 'returns.user']);
        $paymentMethods = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->orderBy('sort_order')->get();
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('sales.show', compact('sale', 'paymentMethods', 'methodLabels'));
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

    public function storeReturn(Request $request, Sale $sale, ReturnService $returns): RedirectResponse
    {
        $data = $request->validate([
            'items'         => ['required', 'array'],
            'items.*'       => ['nullable', 'integer', 'min:0'],
            'refund_method' => ['required', 'string', 'max:50'],
            'restock_items' => ['nullable', 'boolean'],
            'reason'        => ['required', 'string', 'max:255'],
        ]);
        $data['restock_items'] = $request->boolean('restock_items', true);

        try {
            $ret = $returns->createSaleReturn($sale, $data, Auth::user());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', "Retour client {$ret->reference} enregistré.");
    }

    public function returnPdf(SaleReturn $saleReturn, DocumentService $docs)
    {
        $saleReturn->load(['sale.client', 'items.product', 'user']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.return-note', [
            'company'    => $company,
            'docTitle'   => 'BON DE RETOUR CLIENT / AVOIR — ' . $saleReturn->reference,
            'reference'  => $saleReturn->reference,
            'originRef'  => $saleReturn->sale->invoice_number ?? '—',
            'partyLabel' => 'Client',
            'partyName'  => $saleReturn->sale->client->name ?? 'Client comptant',
            'userName'   => $saleReturn->user->name ?? '—',
            'date'       => $saleReturn->created_at->format('d/m/Y H:i'),
            'reason'     => $saleReturn->reason,
            'items'      => $saleReturn->items->map(fn ($i) => [
                'name' => $i->product->designation ?? '—',
                'qty'  => $i->quantity,
                'unit' => $i->unit_price,
                'sub'  => $i->subtotal,
            ]),
            'total'      => $saleReturn->total_returned,
            'credit'     => $saleReturn->credit_applied_amount,
            'refund'     => $saleReturn->refund_amount,
        ])
            ->setPaper('a4')
            ->stream("avoir-{$saleReturn->reference}.pdf");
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
