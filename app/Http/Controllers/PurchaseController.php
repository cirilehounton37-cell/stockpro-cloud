<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\PurchaseService;
use App\Services\ReturnService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Purchase::with(['supplier', 'buyer']);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        $purchases = $query->orderByDesc('created_at')->paginate(15)->appends($request->except('page'));
        $shared = $this->purchaseFormSharedData();

        return view('purchases.index', array_merge(compact('purchases'), $shared));
    }

    public function create(): View
    {
        return view('purchases.create', $this->purchaseFormSharedData());
    }

    private function purchaseFormSharedData(): array
    {
        $products = Product::orderBy('designation')
            ->get()
            ->map(fn ($p) => [
                'id'          => $p->id,
                'designation' => $p->designation,
                'reference'   => $p->reference,
                'barcode'     => $p->barcode,
                'cost'        => (int) $p->purchase_price,
                'stock'       => (int) $p->stock_quantity,
            ])
            ->values()
            ->all();

        $suppliers = Supplier::orderBy('name')
            ->get()
            ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'phone' => $s->phone])
            ->values()
            ->all();

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('code', '!=', 'credit')
            ->orderBy('sort_order')
            ->get();

        return compact('products', 'suppliers', 'paymentMethods');
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $allowedMethods = array_values(array_unique(array_merge(
            ['cash', 'mobile_money', 'mtn_momo', 'moov_money', 'celtiis', 'bank_transfer'],
            PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->pluck('code')->all()
        )));

        $data = $request->validate([
            'supplier_id'           => ['required', Rule::exists('suppliers', 'id')->where('company_id', $companyId)],
            'purchase_date'         => ['nullable', 'date'],
            'invoice_number'        => ['nullable', 'string', 'max:100'],
            'discount'              => ['nullable', 'integer', 'min:0'],
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.product_id'    => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.quantity'      => ['required', 'integer', 'min:1'],
            'items.*.unit_cost'     => ['required', 'integer', 'min:0'],
            'amount_paid'           => ['required', 'integer', 'min:0'],
            'payment_method'        => ['required', Rule::in($allowedMethods)],
            'due_date'              => ['nullable', 'date'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'order_only'            => ['nullable', 'boolean'],
            'notes'                 => ['nullable', 'string', 'max:1000'],
        ]);

        $data['order_only'] = $request->boolean('order_only');

        try {
            $purchase = app(PurchaseService::class)->createPurchase($data, Auth::user());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = $purchase->status === 'ordered'
            ? "Bon de commande {$purchase->reference} enregistré."
            : "Achat {$purchase->reference} enregistré, stock mis à jour.";

        if ($request->input('_drawer') === 'purchase_create') {
            return redirect()->route('purchases.index')
                ->with('success', $msg)
                ->with('created_purchase_id', $purchase->id);
        }

        return redirect()->route('purchases.show', $purchase)->with('success', $msg);
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['items.product', 'supplier', 'buyer', 'payments', 'returns.items.product', 'returns.user']);
        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('code', '!=', 'credit')
            ->orderBy('sort_order')
            ->get();
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('purchases.show', compact('purchase', 'paymentMethods', 'methodLabels'));
    }

    public function invoice(Purchase $purchase, DocumentService $docs)
    {
        $purchase->load(['items.product', 'supplier', 'buyer', 'payments']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.purchase-invoice', compact('purchase', 'company'))
            ->setPaper('a4')
            ->stream('facture-achat-' . $purchase->reference . '.pdf');
    }

    public function receipt(Purchase $purchase, DocumentService $docs)
    {
        $purchase->load(['items.product', 'supplier', 'buyer', 'payments']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.purchase-invoice', [
            'purchase' => $purchase,
            'company'  => $company,
            'docTitle' => 'BON DE RÉCEPTION MARCHANDISES',
        ])
            ->setPaper('a4')
            ->stream('bon-reception-' . $purchase->reference . '.pdf');
    }

    public function receive(Purchase $purchase): RedirectResponse
    {
        try {
            app(PurchaseService::class)->receivePurchase($purchase, Auth::user());
        } catch (\Exception $e) {
            return redirect()->route('purchases.show', $purchase)->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Marchandises réceptionnées, stock mis à jour.');
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        try {
            app(PurchaseService::class)->cancelPurchase($purchase, Auth::user());
        } catch (\Exception $e) {
            return redirect()->route('purchases.show', $purchase)->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Achat annulé, stock corrigé');
    }

    public function pay(Request $request, Purchase $purchase): RedirectResponse
    {
        $allowedMethods = array_values(array_unique(array_merge(
            ['cash', 'mobile_money', 'mtn_momo', 'moov_money', 'celtiis', 'bank_transfer'],
            PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->pluck('code')->all()
        )));

        $data = $request->validate([
            'amount'                => ['required', 'integer', 'min:1'],
            'method'                => ['required', Rule::in($allowedMethods)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            DB::transaction(function () use ($purchase, $data) {
                $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);

                if ($purchase->status === 'cancelled') {
                    throw new \Exception('Cet achat est annulé : aucun paiement possible.');
                }

                $amount = (int) $data['amount'];
                $due = (int) $purchase->balance_due;

                if ($amount > $due) {
                    throw new \Exception('Le montant (' . number_format($amount, 0, ',', ' ') . ' FCFA) dépasse le reste à payer (' . number_format($due, 0, ',', ' ') . ' FCFA).');
                }

                $purchase->amount_paid = (int) $purchase->amount_paid + $amount;
                $purchase->balance_due = $due - $amount;
                $purchase->save();

                $payment = Payment::create([
                    'user_id'               => Auth::id(),
                    'payable_id'            => $purchase->id,
                    'payable_type'          => Purchase::class,
                    'method'                => $data['method'],
                    'amount'                => $amount,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'paid_at'               => Carbon::now(),
                ]);

                AuditService::log(
                    'purchase.paid',
                    "Règlement fournisseur de {$amount} FCFA sur {$purchase->reference}",
                    $payment
                );
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Paiement enregistré');
    }

    public function storeReturn(Request $request, Purchase $purchase, ReturnService $returns): RedirectResponse
    {
        $data = $request->validate([
            'items'   => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0'],
            'reason'  => ['required', 'string', 'max:255'],
        ]);

        try {
            $ret = $returns->createSupplierReturn($purchase, $data, Auth::user());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', "Retour fournisseur {$ret->reference} enregistré.");
    }

    public function returnPdf(SupplierReturn $supplierReturn, DocumentService $docs)
    {
        $supplierReturn->load(['purchase', 'supplier', 'items.product', 'user']);
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.return-note', [
            'company'    => $company,
            'docTitle'   => 'BON DE RETOUR FOURNISSEUR — ' . $supplierReturn->reference,
            'reference'  => $supplierReturn->reference,
            'originRef'  => $supplierReturn->purchase->reference ?? '—',
            'partyLabel' => 'Fournisseur',
            'partyName'  => $supplierReturn->supplier->name ?? '—',
            'userName'   => $supplierReturn->user->name ?? '—',
            'date'       => $supplierReturn->created_at->format('d/m/Y H:i'),
            'reason'     => $supplierReturn->reason,
            'items'      => $supplierReturn->items->map(fn ($i) => [
                'name' => $i->product->designation ?? '—',
                'qty'  => $i->quantity,
                'unit' => $i->unit_cost,
                'sub'  => $i->subtotal,
            ]),
            'total'      => $supplierReturn->total_amount,
            'credit'     => $supplierReturn->credit_applied_amount,
            'refund'     => $supplierReturn->refund_amount,
        ])
            ->setPaper('a4')
            ->stream("retour-fournisseur-{$supplierReturn->reference}.pdf");
    }
}
