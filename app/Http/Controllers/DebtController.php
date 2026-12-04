<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CustomerDebt;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\FinanceService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DebtController extends Controller
{
    public function index(FinanceService $finance): View
    {
        $clientReceivables = $finance->totalClientReceivables();
        $supplierPayables = $finance->totalSupplierPayables();

        $unpaidSales = Sale::with('client:id,name,phone')
            ->where('status', 'completed')
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->orderBy('created_at')
            ->get();

        $customerDebts = CustomerDebt::with('client:id,name,phone')
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('due_date')
            ->orderBy('created_at')
            ->get();

        $unpaidPurchases = Purchase::with('supplier:id,name,company_name,phone')
            ->where('status', 'received')
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->orderBy('created_at')
            ->get();

        $recentPayments = Payment::with(['payable', 'user:id,name'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $clients = Client::orderBy('name')->get(['id', 'name', 'phone']);
        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('code', '!=', 'credit')
            ->orderBy('sort_order')
            ->get();
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('debts.index', compact(
            'clientReceivables',
            'supplierPayables',
            'unpaidSales',
            'customerDebts',
            'unpaidPurchases',
            'recentPayments',
            'clients',
            'paymentMethods',
            'methodLabels'
        ));
    }

    public function storeClientDebt(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();

        $data = $request->validate([
            'client_id'   => ['required', Rule::exists('clients', 'id')->where('company_id', $companyId)],
            'amount'      => ['required', 'integer', 'min:1'],
            'due_date'    => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $debt = DB::transaction(function () use ($data) {
            $year = date('Y');
            $last = CustomerDebt::where('reference', 'like', "DET-{$year}-%")
                ->lockForUpdate()
                ->orderBy('reference', 'desc')
                ->value('reference');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;
            $reference = sprintf('DET-%s-%04d', $year, $next);

            return CustomerDebt::create([
                'client_id'   => $data['client_id'],
                'user_id'     => Auth::id(),
                'reference'   => $reference,
                'amount'      => (int) $data['amount'],
                'amount_paid' => 0,
                'balance_due' => (int) $data['amount'],
                'due_date'    => $data['due_date'] ?? null,
                'description' => $data['description'] ?? null,
                'status'      => 'unpaid',
            ]);
        });

        AuditService::log(
            'debt.created',
            "Dette client {$debt->reference} enregistrée ({$debt->amount} FCFA)",
            $debt
        );

        return redirect()->route('debts.index')->with('success', "Dette client {$debt->reference} enregistrée.");
    }

    public function paymentReceipt(Payment $payment)
    {
        $payment->load(['payable', 'user', 'company']);

        $company = [
            'name'    => $this->setting('company_name', 'value', $payment->company?->name ?? 'STOCKPRO CLOUD'),
            'address' => $this->setting('company_address', 'value', $payment->company?->address ?? ''),
            'phone'   => $this->setting('company_phone', 'value', $payment->company?->phone ?? ''),
        ];

        $labels = array_merge([
            'cash'          => 'Espèces',
            'mobile_money'  => 'Mobile Money',
            'mtn_momo'      => 'MTN Mobile Money',
            'moov_money'    => 'Moov Money',
            'celtiis'       => 'Celtiis',
            'bank_transfer' => 'Virement bancaire',
            'credit'        => 'Crédit',
        ], PaymentMethod::pluck('name', 'code')->all());

        $methodLabel = $labels[$payment->method] ?? $payment->method;

        return Pdf::loadView('debts.receipt', compact('payment', 'company', 'methodLabel'))
            ->setPaper('a5')
            ->stream('recu-paiement-' . ($payment->receipt_number ?: $payment->id) . '.pdf');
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
