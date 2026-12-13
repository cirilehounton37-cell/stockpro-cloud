@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Clôture de caisse {{ $cashSession->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #101d35; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('documents._header', ['company' => $company, 'docTitle' => 'RAPPORT Z DE CAISSE', 'docRef' => $cashSession->reference])

    <table>
        <tr><th>Ouverte par</th><td>{{ $cashSession->opener->name ?? '—' }} ({{ $cashSession->opened_at->format('d/m/Y H:i') }})</td></tr>
        <tr><th>Clôturée par</th><td>{{ $cashSession->closer->name ?? 'En cours' }} {{ $cashSession->closed_at ? '(' . $cashSession->closed_at->format('d/m/Y H:i') . ')' : '' }}</td></tr>
        <tr><th>Fond de caisse initial</th><td class="right">{{ $fmt($cashSession->opening_amount) }}</td></tr>
        <tr><th>Total encaissé (tous modes)</th><td class="right">{{ $fmt($metrics['total_collected']) }}</td></tr>
        <tr><th>Espèces théoriques attendues</th><td class="right"><strong>{{ $fmt($cashSession->status === 'closed' ? $cashSession->expected_cash_amount : $metrics['expected_cash_amount']) }}</strong></td></tr>
        <tr><th>Espèces comptées</th><td class="right">{{ $cashSession->closing_counted_amount !== null ? $fmt($cashSession->closing_counted_amount) : '—' }}</td></tr>
        <tr><th>Écart de caisse</th><td class="right"><strong>{{ $cashSession->discrepancy_amount !== null ? (($cashSession->discrepancy_amount > 0 ? '+' : '') . $fmt($cashSession->discrepancy_amount)) : '—' }}</strong></td></tr>
        @if ($cashSession->discrepancy_note)
            <tr><th>Motif d'écart</th><td>{{ $cashSession->discrepancy_note }}</td></tr>
        @endif
    </table>

    <h4>Détail par moyen de paiement</h4>
    <table>
        <thead><tr><th>Moyen</th><th class="right">Montant encaissé</th></tr></thead>
        <tbody>
            @forelse ($metrics['by_method'] as $code => $amt)
                <tr><td>{{ $methodLabels[$code] ?? $code }}</td><td class="right">{{ $fmt($amt) }}</td></tr>
            @empty
                <tr><td colspan="2">Aucun encaissement enregistré.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
