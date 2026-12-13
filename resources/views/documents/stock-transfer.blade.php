<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Transfert {{ $stockTransfer->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #101d35; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('documents._header', ['company' => $company, 'docTitle' => 'BON DE TRANSFERT', 'docRef' => $stockTransfer->reference])
    <p>
        <strong>Origine :</strong> {{ $stockTransfer->fromStore->name ?? '—' }}<br>
        <strong>Destination :</strong> {{ $stockTransfer->toStore->name ?? '—' }}<br>
        <strong>Date :</strong> {{ $stockTransfer->created_at->format('d/m/Y H:i') }} · <strong>Opérateur :</strong> {{ $stockTransfer->user->name ?? '—' }}<br>
        @if ($stockTransfer->notes) <strong>Remarque :</strong> {{ $stockTransfer->notes }} @endif
    </p>
    <table>
        <thead><tr><th>Produit</th><th class="right">Quantité transférée</th></tr></thead>
        <tbody>
            @foreach ($stockTransfer->items as $item)
                <tr>
                    <td>{{ $item->product->designation ?? '—' }}</td>
                    <td class="right">{{ $item->quantity }} {{ $item->product->unit ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
