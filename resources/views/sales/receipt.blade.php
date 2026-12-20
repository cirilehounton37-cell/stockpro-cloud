<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu {{ $sale->invoice_number }}</title>
    <style>
        @page { margin: 24px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111827; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #6b7280; }
        .center { text-align: center; }
        .right { text-align: right; }
        .header { text-align: center; border-bottom: 1px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
        .meta td { padding: 2px 0; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.lines th { background: #f3f4f6; text-align: left; padding: 5px; border-bottom: 1px solid #d1d5db; }
        table.lines td { padding: 5px; border-bottom: 1px solid #e5e7eb; }
        .totals { width: 100%; margin-top: 12px; }
        .totals td { padding: 3px 0; }
        .total-row td { font-size: 14px; font-weight: bold; border-top: 1px solid #111827; padding-top: 6px; }
        .cancelled { color: #dc2626; font-weight: bold; text-align: center; font-size: 16px; margin: 8px 0; }
        .footer { margin-top: 20px; text-align: center; color: #6b7280; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        @if (!empty($company['logo_data_uri']))
            <img src="{{ $company['logo_data_uri'] }}" alt="Logo" style="max-height:44px; margin-bottom:5px;"><br>
        @endif
        <h1>{{ $company['name'] }}</h1>
        @if ($company['address'])<div class="muted">{{ $company['address'] }}</div>@endif
        @if ($company['phone'])<div class="muted">Tél : {{ $company['phone'] }}</div>@endif
    </div>

    <table class="meta" width="100%">
        <tr>
            <td><strong>Reçu n° {{ $sale->invoice_number }}</strong></td>
            <td class="right">Date : {{ $sale->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Client : {{ $sale->client ? $sale->client->name : 'Client comptant' }}</td>
            <td class="right">Vendeur : {{ $sale->seller->name ?? '-' }}</td>
        </tr>
    </table>

    @if ($sale->status === 'cancelled')
        <div class="cancelled">VENTE ANNULÉE</div>
    @endif

    <table class="lines">
        <thead>
            <tr>
                <th>Produit</th>
                <th class="right">Qté</th>
                <th class="right">Prix</th>
                <th class="right">Remise</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product->designation ?? 'Produit supprimé' }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format($item->unit_price, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format($item->discount, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format($item->subtotal, 0, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr class="total-row">
            <td>TOTAL</td>
            <td class="right">{{ number_format($sale->total_amount, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td>Montant payé ({{ $methodLabel }})</td>
            <td class="right">{{ number_format($sale->amount_paid, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td><strong>Reste à payer</strong></td>
            <td class="right"><strong>{{ number_format($sale->balance_due, 0, ',', ' ') }} FCFA</strong></td>
        </tr>
    </table>

    <div class="footer">Merci pour votre confiance !</div>
</body>
</html>