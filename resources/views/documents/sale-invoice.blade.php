<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture {{ $sale->invoice_number }}</title>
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
        'docTitle' => 'FACTURE DE VENTE',
        'docRef'   => $sale->invoice_number,
        'docDate'  => $sale->created_at->format('d/m/Y H:i'),
    ])

    <div class="box">
        <table style="width:100%;">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    <strong>Client :</strong> {{ $sale->client?->name ?? 'Client comptant' }}<br>
                    @if ($sale->client?->phone)Tél : {{ $sale->client->phone }}<br>@endif
                    @if ($sale->client?->address)Adresse : {{ $sale->client->address }}@endif
                </td>
                <td style="width:50%; vertical-align:top; text-align:right;">
                    <strong>Vendeur :</strong> {{ $sale->seller?->name ?? '—' }}<br>
                    <strong>Mode de paiement :</strong> {{ $methodLabel }}<br>
                    <strong>Statut :</strong> {{ $sale->status === 'completed' ? 'Validée' : 'Annulée' }}
                </td>
            </tr>
        </table>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Produit</th>
                <th class="right">Qté</th>
                <th class="right">Prix unitaire</th>
                <th class="right">Remise</th>
                <th class="right">Sous-total (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product->designation ?? 'Produit supprimé' }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format((int) $item->unit_price, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $item->discount, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format((int) $item->subtotal, 0, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        @if ($sale->global_discount > 0)
            <tr>
                <td>Réduction commerciale</td>
                <td class="right">- {{ number_format((int) $sale->global_discount, 0, ',', ' ') }} FCFA</td>
            </tr>
        @endif
        <tr class="grand">
            <td>TOTAL NET</td>
            <td class="right">{{ number_format((int) $sale->total_amount, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td>Montant payé</td>
            <td class="right">{{ number_format((int) $sale->amount_paid, 0, ',', ' ') }} FCFA</td>
        </tr>
        @if ($sale->change_due > 0)
            <tr>
                <td>Monnaie rendue</td>
                <td class="right">{{ number_format((int) $sale->change_due, 0, ',', ' ') }} FCFA</td>
            </tr>
        @endif
        <tr>
            <td><strong>Reste à payer</strong></td>
            <td class="right"><strong>{{ number_format((int) $sale->balance_due, 0, ',', ' ') }} FCFA</strong></td>
        </tr>
    </table>

    <div class="footer">{{ $company['footer'] }}</div>
</body>
</html>
