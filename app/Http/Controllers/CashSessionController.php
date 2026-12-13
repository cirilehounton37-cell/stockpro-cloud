<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\AuditService;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function index(): View
    {
        $activeSession = CashSession::with(['opener:id,name'])
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $activeSummary = $activeSession ? $this->computeSessionMetrics($activeSession) : null;

        $sessions = CashSession::with(['opener:id,name', 'closer:id,name'])
            ->orderByDesc('opened_at')
            ->paginate(15);

        return view('cash.index', compact('activeSession', 'activeSummary', 'sessions'));
    }

    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening_amount' => ['required', 'integer', 'min:0'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        if (CashSession::where('status', 'open')->exists()) {
            return back()->with('error', 'Une session de caisse est déjà ouverte. Fermez-la avant d\'en ouvrir une nouvelle.');
        }

        $year = date('Y');
        $last = CashSession::where('reference', 'like', "CAI-{$year}-%")
            ->orderBy('reference', 'desc')
            ->value('reference');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;
        $reference = sprintf('CAI-%s-%04d', $year, $next);

        $session = CashSession::create([
            'user_id'        => Auth::id(),
            'reference'      => $reference,
            'status'         => 'open',
            'opening_amount' => (int) $data['opening_amount'],
            'notes'          => $data['notes'] ?? null,
            'opened_at'      => now(),
        ]);

        AuditService::log(
            'cash.opened',
            "Ouverture de caisse {$reference} (fond initial : {$session->opening_amount} FCFA)",
            $session
        );

        return redirect()->route('cash.index')->with('success', "Caisse {$reference} ouverte.");
    }

    public function show(CashSession $cashSession): View
    {
        $cashSession->load(['opener:id,name', 'closer:id,name']);
        $metrics = $this->computeSessionMetrics($cashSession);
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        $sales = $cashSession->sales()->with('client:id,name')->orderByDesc('created_at')->get();
        $payments = $cashSession->payments()->with('user:id,name')->orderByDesc('paid_at')->get();

        return view('cash.show', compact('cashSession', 'metrics', 'methodLabels', 'sales', 'payments'));
    }

    public function close(Request $request, CashSession $cashSession): RedirectResponse
    {
        $data = $request->validate([
            'closing_counted_amount' => ['required', 'integer', 'min:0'],
            'discrepancy_note'       => ['nullable', 'string', 'max:500'],
        ]);

        if ($cashSession->status === 'closed') {
            return back()->with('error', 'Cette session de caisse est déjà clôturée.');
        }

        $metrics = $this->computeSessionMetrics($cashSession);
        $counted = (int) $data['closing_counted_amount'];
        $discrepancy = $counted - $metrics['expected_cash_amount'];

        if ($discrepancy !== 0 && empty(trim((string) ($data['discrepancy_note'] ?? '')))) {
            return back()->withInput()->with('error', 'Un écart de caisse a été détecté (' . ($discrepancy > 0 ? '+' : '') . "{$discrepancy} FCFA). Veuillez saisir un motif.");
        }

        $cashSession->update([
            'closed_by'              => Auth::id(),
            'status'                 => 'closed',
            'expected_cash_amount'   => $metrics['expected_cash_amount'],
            'expected_total_amount'  => $metrics['expected_total_amount'],
            'closing_counted_amount' => $counted,
            'discrepancy_amount'     => $discrepancy,
            'discrepancy_note'       => $data['discrepancy_note'] ?? null,
            'closed_at'              => now(),
        ]);

        AuditService::log(
            'cash.closed',
            "Fermeture de caisse {$cashSession->reference} (écart : {$discrepancy} FCFA)",
            $cashSession,
            ['expected_cash' => $metrics['expected_cash_amount'], 'counted' => $counted, 'discrepancy' => $discrepancy]
        );

        return redirect()->route('cash.show', $cashSession)->with('success', "Caisse {$cashSession->reference} clôturée.");
    }

    public function reportPdf(CashSession $cashSession, DocumentService $docs)
    {
        $cashSession->load(['opener:id,name', 'closer:id,name']);
        $metrics = $this->computeSessionMetrics($cashSession);
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.cash-session', compact('cashSession', 'metrics', 'methodLabels', 'company'))
            ->setPaper('a4')
            ->stream("cloture-caisse-{$cashSession->reference}.pdf");
    }

    private function computeSessionMetrics(CashSession $session): array
    {
        $byMethod = Payment::where('cash_session_id', $session->id)
            ->select('method', DB::raw('COALESCE(SUM(amount), 0) as total'))
            ->groupBy('method')
            ->pluck('total', 'method')
            ->map(fn ($v) => (int) $v)
            ->all();

        $cashIn = (int) ($byMethod['cash'] ?? 0) + (int) ($byMethod['especes'] ?? 0);
        $otherIn = 0;
        foreach ($byMethod as $method => $amt) {
            if (! in_array($method, ['cash', 'especes'], true)) {
                $otherIn += (int) $amt;
            }
        }

        $totalCollected = $cashIn + $otherIn;
        $expectedCash = (int) $session->opening_amount + $cashIn;
        $salesTotal = (int) Sale::where('cash_session_id', $session->id)
            ->where('status', 'completed')
            ->sum('total_amount');

        return [
            'by_method'             => $byMethod,
            'cash_in'               => $cashIn,
            'other_in'              => $otherIn,
            'total_collected'       => $totalCollected,
            'expected_cash_amount'  => $expectedCash,
            'expected_total_amount' => (int) $session->opening_amount + $totalCollected,
            'sales_total'           => $salesTotal,
        ];
    }
}
