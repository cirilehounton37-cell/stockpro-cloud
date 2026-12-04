<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Relevé client {{ $client->name }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1e293b; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #101d35; color: #fff; padding: 6px; text-align: left; font-size: 10px; }
        table.items td { padding: 6px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .summary { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; margin-bottom: 12px; }
    </style>
</head>
<body>
    @include('documents._header', [
        'company'  => $company,
        'docTitle' => 'RELEVÉ COMPTE CLIENT',
        'docRef'   => $client->name,
        'docDate'  => now()->format('d/m/Y H:i'),
    ])

    <div class="summary">
        <strong>Client :</strong> {{ $client->name }}
        @if ($client->phone) • Tél : {{ $client->phone }}@endif
        @if ($client->email) • {{ $client->email }}@endif
        <br>
        <strong>Total achats :</strong> {{ number_format($totalPurchases, 0, ',', ' ') }} FCFA •
        <strong>Total payé :</strong> {{ number_format($totalPaid, 0, ',', ' ') }} FCFA •
        <strong>Solde restant dû :</strong> {{ number_format($debt, 0, ',', ' ') }} FCFA
    </div>

    <h4>Ventes enregistrées</h4>
    <table class="items">
        <thead>
            <tr>
                <th>Facture</th>
                <th>Date</th>
                <th class="right">Total (FCFA)</th>
                <th class="right">Payé (FCFA)</th>
                <th class="right">Reste dû (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sales as $s)
                <tr>
                    <td>{{ $s->invoice_number }}</td>
                    <td>{{ $s->created_at->format('d/m/Y') }}</td>
                    <td class="right">{{ number_format((int) $s->total_amount, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $s->amount_paid, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $s->balance_due, 0, ',', ' ') }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Aucune vente.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($customerDebts->isNotEmpty())
        <h4 style="margin-top:16px;">Autres dettes</h4>
        <table class="items">
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Description</th>
                    <th class="right">Montant</th>
                    <th class="right">Payé</th>
                    <th class="right">Reste dû</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($customerDebts as $d)
                    <tr>
                        <td>{{ $d->reference }}</td>
                        <td>{{ $d->description ?: '—' }}</td>
                        <td class="right">{{ number_format((int) $d->amount, 0, ',', ' ') }}</td>
                        <td class="right">{{ number_format((int) $d->amount_paid, 0, ',', ' ') }}</td>
                        <td class="right">{{ number_format((int) $d->balance_due, 0, ',', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
