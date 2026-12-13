<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function index(): View
    {
        $quotes = Quote::with(['client:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('quotes.index', compact('quotes'));
    }

    public function create(): View
    {
        $products = Product::orderBy('designation')->get(['id', 'designation', 'reference', 'sale_price', 'stock_quantity', 'unit']);
        $clients = Client::orderBy('name')->get(['id', 'name', 'phone']);

        return view('quotes.create', compact('products', 'clients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'client_id'          => ['nullable', Rule::exists('clients', 'id')->where('company_id', $companyId)],
            'valid_until'        => ['nullable', 'date'],
            'notes'              => ['nullable', 'string', 'max:1000'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.discount'   => ['nullable', 'integer', 'min:0'],
        ]);

        $quote = DB::transaction(function () use ($data): Quote {
            $year = date('Y');
            $last = Quote::where('reference', 'like', "DEV-{$year}-%")->lockForUpdate()->orderBy('reference', 'desc')->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('DEV-%s-%04d', $year, $next);

            $total = 0;
            $lines = [];
            foreach ($data['items'] as $row) {
                $p = Product::findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                $disc = (int) ($row['discount'] ?? 0);
                $sub = max(0, ((int) $p->sale_price * $qty) - $disc);
                $total += $sub;
                $lines[] = [
                    'product_id' => $p->id,
                    'quantity'   => $qty,
                    'unit_price' => (int) $p->sale_price,
                    'discount'   => $disc,
                    'subtotal'   => $sub,
                ];
            }

            $quote = Quote::create([
                'client_id'    => $data['client_id'] ?? null,
                'user_id'      => Auth::id(),
                'reference'    => $reference,
                'status'       => 'sent',
                'valid_until'  => $data['valid_until'] ?? now()->addDays(15)->toDateString(),
                'total_amount' => $total,
                'notes'        => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $line['quote_id'] = $quote->id;
                QuoteItem::create($line);
            }

            return $quote;
        });

        AuditService::log('quote.created', "Devis {$quote->reference} créé ({$quote->total_amount} FCFA)", $quote);

        return redirect()->route('quotes.show', $quote)->with('success', "Devis {$quote->reference} enregistré.");
    }

    public function show(Quote $quote): View
    {
        $quote->load(['client', 'user', 'items.product', 'convertedSale']);
        $paymentMethods = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->orderBy('sort_order')->get();

        return view('quotes.show', compact('quote', 'paymentMethods'));
    }

    public function pdf(Quote $quote, DocumentService $docs)
    {
        $quote->load(['client', 'user', 'items.product']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.quote', compact('quote', 'company'))
            ->setPaper('a4')
            ->stream("devis-{$quote->reference}.pdf");
    }

    public function convertToSale(Request $request, Quote $quote, SaleService $saleService): RedirectResponse
    {
        if ($quote->status === 'converted' && $quote->converted_sale_id) {
            return redirect()->route('sales.show', $quote->converted_sale_id)
                ->with('error', 'Ce devis a déjà été converti en facture.');
        }

        $quote->load('items');
        $payload = [
            'client_id'       => $quote->client_id,
            'payment_method'  => $request->input('payment_method', 'cash'),
            'amount_paid'     => (int) $request->input('amount_paid', $quote->total_amount),
            'global_discount' => 0,
            'items'           => $quote->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'quantity'   => $i->quantity,
                'discount'   => $i->discount,
            ])->all(),
        ];

        try {
            $sale = $saleService->createSale($payload, Auth::user());
            $quote->update(['status' => 'converted', 'converted_sale_id' => $sale->id]);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', "Devis {$quote->reference} converti en facture {$sale->invoice_number}.");
    }
}
