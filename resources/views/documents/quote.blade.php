@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Devis {{ $quote->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #101d35; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('documents._header', ['company' => $company, 'docTitle' => 'DEVIS / PROFORMA', 'docRef' => $quote->reference, 'docDate' => $quote->created_at->format('d/m/Y')])
    <p>
        <strong>Client :</strong> {{ $quote->client->name ?? 'Client comptant' }}<br>
        <strong>Date :</strong> {{ $quote->created_at->format('d/m/Y') }} ·
        <strong>Validité :</strong> {{ $quote->valid_until?->format('d/m/Y') ?: '15 jours' }}
    </p>
    <table>
        <thead>
            <tr>
                <th>Produit</th>
                <th class="right">Qté</th>
                <th class="right">Prix unitaire</th>
                <th class="right">Remise</th>
                <th class="right">Sous-total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quote->items as $item)
                <tr>
                    <td>{{ $item->product->designation ?? '—' }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ $fmt($item->unit_price) }}</td>
                    <td class="right">{{ $fmt($item->discount) }}</td>
                    <td class="right">{{ $fmt($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="right" style="margin-top:12px; font-size:13px;"><strong>TOTAL DEVIS : {{ $fmt($quote->total_amount) }}</strong></p>
    @if ($quote->notes)
        <p><strong>Conditions :</strong> {{ $quote->notes }}</p>
    @endif
</body>
</html>
