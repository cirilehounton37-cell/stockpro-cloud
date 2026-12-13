<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\AuditService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(): View
    {
        $orders = CustomerOrder::with(['client:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('orders.index', compact('orders'));
    }

    public function create(): View
    {
        $products = Product::orderBy('designation')->get(['id', 'designation', 'reference', 'sale_price', 'stock_quantity', 'unit']);
        $clients = Client::orderBy('name')->get(['id', 'name', 'phone']);

        return view('orders.create', compact('products', 'clients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'client_id'          => ['required', Rule::exists('clients', 'id')->where('company_id', $companyId)],
            'delivery_date'      => ['nullable', 'date'],
            'advance_paid'       => ['nullable', 'integer', 'min:0'],
            'notes'              => ['nullable', 'string', 'max:1000'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($data): CustomerOrder {
            $year = date('Y');
            $last = CustomerOrder::where('reference', 'like', "CMD-{$year}-%")->lockForUpdate()->orderBy('reference', 'desc')->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('CMD-%s-%04d', $year, $next);

            $total = 0;
            $lines = [];
            foreach ($data['items'] as $row) {
                $p = Product::findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                $sub = (int) $p->sale_price * $qty;
                $total += $sub;
                $lines[] = [
                    'product_id' => $p->id,
                    'quantity'   => $qty,
                    'unit_price' => (int) $p->sale_price,
                    'subtotal'   => $sub,
                ];
            }

            $advance = min($total, (int) ($data['advance_paid'] ?? 0));

            $order = CustomerOrder::create([
                'client_id'     => $data['client_id'],
                'user_id'       => Auth::id(),
                'reference'     => $reference,
                'status'        => 'confirmed',
                'delivery_date' => $data['delivery_date'] ?? null,
                'total_amount'  => $total,
                'advance_paid'  => $advance,
                'notes'         => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $line['customer_order_id'] = $order->id;
                CustomerOrderItem::create($line);
            }

            return $order;
        });

        AuditService::log('order.created', "Commande client {$order->reference} enregistrée ({$order->total_amount} FCFA)", $order);

        return redirect()->route('orders.show', $order)->with('success', "Commande client {$order->reference} enregistrée.");
    }

    public function show(CustomerOrder $order): View
    {
        $order->load(['client', 'user', 'items.product', 'convertedSale']);
        $paymentMethods = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->orderBy('sort_order')->get();

        return view('orders.show', compact('order', 'paymentMethods'));
    }

    public function deliver(Request $request, CustomerOrder $order, SaleService $saleService): RedirectResponse
    {
        if ($order->status === 'delivered' && $order->converted_sale_id) {
            return redirect()->route('sales.show', $order->converted_sale_id)
                ->with('error', 'Cette commande est déjà livrée et facturée.');
        }

        $order->load('items');
        $paidNow = min($order->total_amount, max((int) $order->advance_paid, (int) $request->input('amount_paid', $order->total_amount)));

        $payload = [
            'client_id'       => $order->client_id,
            'payment_method'  => $request->input('payment_method', 'cash'),
            'amount_paid'     => $paidNow,
            'global_discount' => 0,
            'items'           => $order->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'quantity'   => $i->quantity,
                'discount'   => 0,
            ])->all(),
        ];

        try {
            $sale = $saleService->createSale($payload, Auth::user());
            $order->update(['status' => 'delivered', 'converted_sale_id' => $sale->id]);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', "Commande {$order->reference} livrée et facturée ({$sale->invoice_number}).");
    }
}
