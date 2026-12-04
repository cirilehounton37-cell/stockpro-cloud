<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Relevé fournisseur {{ $supplier->name }}</title>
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
        'docTitle' => 'RELEVÉ FOURNISSEUR',
        'docRef'   => $supplier->name,
        'docDate'  => now()->format('d/m/Y H:i'),
    ])

    <div class="summary">
        <strong>Fournisseur :</strong> {{ $supplier->name }}
        @if ($supplier->company_name) ({{ $supplier->company_name }})@endif
        @if ($supplier->phone) • Tél : {{ $supplier->phone }}@endif
        <br>
        <strong>Total achats :</strong> {{ number_format($totalPurchases, 0, ',', ' ') }} FCFA •
        <strong>Payé :</strong> {{ number_format($totalPaid, 0, ',', ' ') }} FCFA •
        <strong>Reste à payer :</strong> {{ number_format($balanceDue, 0, ',', ' ') }} FCFA
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Référence</th>
                <th>Date</th>
                <th class="right">Total (FCFA)</th>
                <th class="right">Payé (FCFA)</th>
                <th class="right">Reste à payer (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($purchases as $p)
                <tr>
                    <td>{{ $p->reference }}</td>
                    <td>{{ $p->created_at->format('d/m/Y') }}</td>
                    <td class="right">{{ number_format((int) $p->total_amount, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $p->amount_paid, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $p->balance_due, 0, ',', ' ') }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Aucun achat enregistré.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
