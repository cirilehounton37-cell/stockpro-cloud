<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture achat {{ $purchase->reference }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.items th { background: #101d35; color: #fff; padding: 7px; text-align: left; font-size: 10px; }
        table.items td { padding: 7px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right !important; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; border-radius: 4px; margin-bottom: 12px; }
        .totals { width: 48%; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
        .totals td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; }
        .totals tr.grand td { font-size: 13px; font-weight: bold; background: #101d35; color: #fff; }
        .footer { margin-top: 28px; padding-top: 8px; border-top: 1px solid #cbd5e1; text-align: center; font-size: 10px; color: #64748b; }
    </style>
</head>
<body>
    @include('documents._header', [
        'company'  => $company,
        'docTitle' => "FACTURE D'ACHAT",
        'docRef'   => $purchase->reference,
        'docDate'  => $purchase->created_at->format('d/m/Y H:i'),
    ])

    <div class="box">
        <table style="width:100%;">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    <strong>Fournisseur :</strong> {{ $purchase->supplier?->name ?? '—' }}<br>
                    @if ($purchase->supplier?->company_name)Entreprise : {{ $purchase->supplier->company_name }}<br>@endif
                    @if ($purchase->supplier?->phone)Tél : {{ $purchase->supplier->phone }}@endif
                </td>
                <td style="width:50%; vertical-align:top; text-align:right;">
                    <strong>Acheteur :</strong> {{ $purchase->buyer?->name ?? '—' }}<br>
                    <strong>Statut :</strong> {{ $purchase->status === 'received' ? 'Reçu' : 'Annulé' }}
                    @if ($purchase->due_date)<br><strong>Échéance :</strong> {{ $purchase->due_date->format('d/m/Y') }}@endif
                </td>
            </tr>
        </table>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Produit</th>
                <th class="right">Quantité reçue</th>
                <th class="right">Prix unitaire (FCFA)</th>
                <th class="right">Sous-total (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $item)
                <tr>
                    <td>{{ $item->product->designation ?? 'Produit supprimé' }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format((int) $item->unit_cost, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $item->subtotal, 0, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr class="grand">
            <td>TOTAL ACHAT</td>
            <td class="right">{{ number_format((int) $purchase->total_amount, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td>Montant payé</td>
            <td class="right">{{ number_format((int) $purchase->amount_paid, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td><strong>Reste à payer</strong></td>
            <td class="right"><strong>{{ number_format((int) $purchase->balance_due, 0, ',', ' ') }} FCFA</strong></td>
        </tr>
    </table>

    <div class="footer">{{ $company['footer'] }}</div>
</body>
</html>
