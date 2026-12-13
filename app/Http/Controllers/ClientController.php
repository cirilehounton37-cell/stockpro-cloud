<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Client;
use App\Models\CustomerDebt;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\AuditService;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $query = Client::withCount(['sales as sales_count' => fn ($q) => $q->where('status', 'completed')])
            ->withSum(['sales as sales_debt' => fn ($q) => $q->where('status', 'completed')], 'balance_due')
            ->withSum(['customerDebts as manual_debt' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial'])], 'balance_due');

        if ($request->filled('q')) {
            $term = '%' . $request->input('q') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term));
        }

        if ($request->boolean('debt')) {
            $query->where(function ($q) {
                $q->whereHas('sales', fn ($s) => $s->where('status', 'completed')->where('balance_due', '>', 0))
                    ->orWhereHas('customerDebts', fn ($d) => $d->whereIn('status', ['unpaid', 'partial'])->where('balance_due', '>', 0));
            });
        }

        $clients = $query->orderBy('name')->paginate(15)->appends($request->except('page'));
        $clients->getCollection()->transform(function ($c) {
            $c->debt = (int) ($c->sales_debt ?? 0) + (int) ($c->manual_debt ?? 0);

            return $c;
        });

        return view('clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('clients.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city'    => ['nullable', 'string', 'max:100'],
            'notes'   => ['nullable', 'string', 'max:1000'],
        ]);

        $client = Client::create($data);

        AuditService::log('client.created', "Création du client {$client->name}", $client);

        if ($request->input('_drawer') === 'client_create') {
            return redirect()->route('clients.index')->with('success', "Client {$client->name} créé avec succès.");
        }

        return redirect()->route('clients.show', $client)->with('success', 'Client créé avec succès');
    }

    public function show(Client $client): View
    {
        $sales = $client->sales()->with('payments')->orderByDesc('created_at')->paginate(10);

        $completed = $client->sales()->where('status', 'completed');
        $salesDebt = (int) (clone $completed)->sum('balance_due');
        $manualDebt = (int) $client->customerDebts()->whereIn('status', ['unpaid', 'partial'])->sum('balance_due');
        $debt = $salesDebt + $manualDebt;

        $totalPurchases = (int) (clone $completed)->sum('total_amount');
        $totalPaid = (int) (clone $completed)->sum('amount_paid')
            + (int) $client->customerDebts()->where('status', '!=', 'cancelled')->sum('amount_paid');

        $unpaidSales = $client->sales()
            ->where('status', 'completed')
            ->where('balance_due', '>', 0)
            ->orderBy('created_at')
            ->get();

        $customerDebts = $client->customerDebts()
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('created_at')
            ->get();

        $saleIds = $client->sales()->pluck('id');
        $debtIds = $client->customerDebts()->pluck('id');

        $payments = Payment::where(function ($q) use ($saleIds, $debtIds) {
            $q->where(fn ($sq) => $sq->where('payable_type', Sale::class)->whereIn('payable_id', $saleIds))
                ->orWhere(fn ($dq) => $dq->where('payable_type', CustomerDebt::class)->whereIn('payable_id', $debtIds));
        })
            ->orderByDesc('paid_at')
            ->limit(20)
            ->get();

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('code', '!=', 'credit')
            ->orderBy('sort_order')
            ->get();
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('clients.show', compact(
            'client',
            'sales',
            'debt',
            'totalPurchases',
            'totalPaid',
            'unpaidSales',
            'customerDebts',
            'payments',
            'paymentMethods',
            'methodLabels'
        ));
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city'    => ['nullable', 'string', 'max:100'],
            'notes'   => ['nullable', 'string', 'max:1000'],
        ]);

        $client->update($data);

        AuditService::log('client.updated', "Modification du client {$client->name}", $client);

        return redirect()->route('clients.show', $client)->with('success', 'Client mis à jour');
    }

    public function destroy(Client $client): RedirectResponse
    {
        if ($client->sales()->exists() || $client->customerDebts()->exists()) {
            return back()->with('error', 'Ce client possède un historique de ventes ou dettes : il ne peut pas être supprimé.');
        }

        $name = $client->name;
        $client->delete();

        AuditService::log('client.deleted', "Suppression du client {$name}");

        return redirect()->route('clients.index')->with('success', 'Client supprimé');
    }

    public function pay(Request $request, Client $client): RedirectResponse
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
            DB::transaction(function () use ($client, $data) {
                $sales = Sale::where('client_id', $client->id)
                    ->where('status', 'completed')
                    ->where('balance_due', '>', 0)
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $debts = CustomerDebt::where('client_id', $client->id)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->where('balance_due', '>', 0)
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $totalDue = (int) $sales->sum('balance_due') + (int) $debts->sum('balance_due');
                $amount = (int) $data['amount'];

                if ($amount > $totalDue) {
                    throw new \Exception('Le montant (' . number_format($amount, 0, ',', ' ') . ' FCFA) dépasse la dette du client (' . number_format($totalDue, 0, ',', ' ') . ' FCFA).');
                }

                $remaining = $amount;
                $year = date('Y');
                $lastRec = Payment::where('receipt_number', 'like', "REC-{$year}-%")
                    ->lockForUpdate()
                    ->orderBy('receipt_number', 'desc')
                    ->value('receipt_number');
                $recSeq = $lastRec ? ((int) substr($lastRec, -4)) : 0;

                foreach ($sales as $sale) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $apply = min($remaining, (int) $sale->balance_due);
                    $sale->amount_paid = (int) $sale->amount_paid + $apply;
                    $sale->balance_due = (int) $sale->balance_due - $apply;
                    $sale->save();

                    $openSessionId = CashSession::where('status', 'open')->latest('opened_at')->value('id');

                    $recSeq++;
                    Payment::create([
                        'user_id'               => Auth::id(),
                        'cash_session_id'       => $openSessionId,
                        'payable_id'            => $sale->id,
                        'payable_type'          => Sale::class,
                        'method'                => $data['method'],
                        'amount'                => $apply,
                        'transaction_reference' => $data['transaction_reference'] ?? null,
                        'receipt_number'        => sprintf('REC-%s-%04d', $year, $recSeq),
                        'paid_at'               => Carbon::now(),
                    ]);

                    $remaining -= $apply;
                }

                foreach ($debts as $debt) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $apply = min($remaining, (int) $debt->balance_due);
                    $debt->amount_paid = (int) $debt->amount_paid + $apply;
                    $debt->balance_due = (int) $debt->balance_due - $apply;
                    $debt->status = $debt->balance_due === 0 ? 'paid' : 'partial';
                    $debt->save();

                    $openSessionId = CashSession::where('status', 'open')->latest('opened_at')->value('id');

                    $recSeq++;
                    Payment::create([
                        'user_id'               => Auth::id(),
                        'cash_session_id'       => $openSessionId,
                        'payable_id'            => $debt->id,
                        'payable_type'          => CustomerDebt::class,
                        'method'                => $data['method'],
                        'amount'                => $apply,
                        'transaction_reference' => $data['transaction_reference'] ?? null,
                        'receipt_number'        => sprintf('REC-%s-%04d', $year, $recSeq),
                        'paid_at'               => Carbon::now(),
                    ]);

                    $remaining -= $apply;
                }

                AuditService::log(
                    'client.payment_collected',
                    "Encaissement de {$amount} FCFA sur la dette de {$client->name}",
                    $client,
                    ['amount' => $amount, 'method' => $data['method']]
                );
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $target = $request->input('redirect_to') === 'debts'
            ? route('debts.index')
            : route('clients.show', $client);

        return redirect($target)->with('success', 'Paiement enregistré et soldes recalculés.');
    }

    public function statement(Client $client, DocumentService $docs)
    {
        $sales = $client->sales()->where('status', 'completed')->orderByDesc('created_at')->get();
        $customerDebts = $client->customerDebts()->where('status', '!=', 'cancelled')->orderByDesc('created_at')->get();

        $totalPurchases = (int) $sales->sum('total_amount');
        $totalPaid = (int) $sales->sum('amount_paid') + (int) $customerDebts->sum('amount_paid');
        $debt = (int) $sales->sum('balance_due') + (int) $customerDebts->sum('balance_due');

        $company = $docs->companyHeader();

        return Pdf::loadView('documents.client-statement', compact(
            'client',
            'sales',
            'customerDebts',
            'totalPurchases',
            'totalPaid',
            'debt',
            'company'
        ))->setPaper('a4')->stream('releve-client-' . $client->id . '.pdf');
    }
}
