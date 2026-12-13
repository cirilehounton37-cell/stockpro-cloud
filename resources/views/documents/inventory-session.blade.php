@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Inventaire {{ $inventorySession->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #101d35; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('documents._header', ['company' => $company, 'docTitle' => "PROCÈS-VERBAL D'INVENTAIRE", 'docRef' => $inventorySession->reference])
    <p>
        Statut : <strong>{{ $inventorySession->status === 'completed' ? 'Validé' : 'Brouillon' }}</strong> ·
        Créé par : {{ $inventorySession->creator->name ?? '—' }} ·
        @if ($inventorySession->validator) Validé par : {{ $inventorySession->validator->name }} ({{ $inventorySession->completed_at?->format('d/m/Y H:i') }}) @endif
    </p>
    <table>
        <thead>
            <tr>
                <th>Produit</th>
                <th class="right">Théorique</th>
                <th class="right">Compté</th>
                <th class="right">Écart</th>
                <th class="right">Valeur écart</th>
                <th>Motif</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($inventorySession->items as $item)
                <tr>
                    <td>{{ $item->product->designation ?? '—' }}</td>
                    <td class="right">{{ $item->expected_quantity }}</td>
                    <td class="right">{{ $item->counted_quantity }}</td>
                    <td class="right">{{ $item->variance > 0 ? '+' : '' }}{{ $item->variance }}</td>
                    <td class="right">{{ $fmt($item->variance_value) }}</td>
                    <td>{{ $item->reason ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
