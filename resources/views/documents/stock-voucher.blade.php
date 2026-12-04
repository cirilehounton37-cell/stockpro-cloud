<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bon de mouvement #{{ $movement->id }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.grid th { background: #101d35; color: #fff; padding: 7px; text-align: left; }
        table.grid td { padding: 8px 7px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .signs { width: 100%; margin-top: 40px; }
        .signs td { width: 50%; text-align: center; padding-top: 30px; color: #475569; }
    </style>
</head>
<body>
    @php
        $title = match ($movement->type) {
            'IN'     => "BON D'ENTRÉE EN STOCK",
            'OUT'    => 'BON DE SORTIE DE STOCK',
            default  => "BON D'AJUSTEMENT DE STOCK",
        };
    @endphp

    @include('documents._header', [
        'company'  => $company,
        'docTitle' => $title,
        'docRef'   => 'MVT-' . str_pad((string) $movement->id, 6, '0', STR_PAD_LEFT),
        'docDate'  => $movement->created_at?->format('d/m/Y H:i'),
    ])

    <table class="grid">
        <thead>
            <tr>
                <th>Produit</th>
                <th>Motif / Référence</th>
                <th class="right">Avant</th>
                <th class="right">Quantité</th>
                <th class="right">Après</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $movement->product->designation ?? '—' }}</td>
                <td>{{ $movement->reason ?: '—' }}</td>
                <td class="right">{{ $movement->quantity_before }}</td>
                <td class="right"><strong>{{ $movement->quantity }} {{ $movement->product->unit ?? '' }}</strong></td>
                <td class="right">{{ $movement->quantity_after }}</td>
            </tr>
        </tbody>
    </table>

    <p style="margin-top:14px;"><strong>Opérateur :</strong> {{ $movement->user->name ?? '—' }}</p>

    <table class="signs">
        <tr>
            <td>Signature magasinier</td>
            <td>Visa responsable</td>
        </tr>
    </table>
</body>
</html>
