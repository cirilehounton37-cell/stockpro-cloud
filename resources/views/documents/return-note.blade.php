@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $reference }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #101d35; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('documents._header', ['company' => $company, 'docTitle' => $docTitle, 'docRef' => $reference, 'docDate' => $date])

    <p>
        <strong>Document d'origine :</strong> {{ $originRef }}<br>
        <strong>{{ $partyLabel }} :</strong> {{ $partyName }}<br>
        <strong>Date :</strong> {{ $date }} · <strong>Opérateur :</strong> {{ $userName }}<br>
        <strong>Motif :</strong> {{ $reason }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Produit</th>
                <th class="right">Quantité retournée</th>
                <th class="right">Prix unitaire</th>
                <th class="right">Sous-total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['name'] }}</td>
                    <td class="right">{{ $item['qty'] }}</td>
                    <td class="right">{{ $fmt($item['unit']) }}</td>
                    <td class="right">{{ $fmt($item['sub']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table>
        <tr><th>Total retour</th><td class="right"><strong>{{ $fmt($total) }}</strong></td></tr>
        <tr><th>Imputé sur solde / dette</th><td class="right">{{ $fmt($credit) }}</td></tr>
        <tr><th>Montant remboursé</th><td class="right"><strong>{{ $fmt($refund) }}</strong></td></tr>
    </table>
</body>
</html>
