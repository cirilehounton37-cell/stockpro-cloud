<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu de paiement {{ $payment->receipt_number ?: ('PAY-' . $payment->id) }}</title>
    <style>
        @page { margin: 24px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #101d35; }
        .header { text-align: center; border-bottom: 2px solid #101d35; padding-bottom: 8px; margin-bottom: 14px; }
        h1 { font-size: 17px; margin: 0; color: #101d35; }
        .muted { color: #64748b; }
        .badge { display: inline-block; padding: 3px 8px; background: #18bd8b; color: #101d35; font-weight: bold; border-radius: 4px; margin-top: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td { padding: 6px 4px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .amount-box { margin-top: 16px; padding: 10px; background: #f1f5f9; border-left: 4px solid #18bd8b; font-size: 14px; font-weight: bold; }
        .footer { margin-top: 24px; text-align: center; color: #64748b; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $company['name'] }}</h1>
        @if ($company['address'])<div class="muted">{{ $company['address'] }}</div>@endif
        @if ($company['phone'])<div class="muted">Tél : {{ $company['phone'] }}</div>@endif
        <div class="badge">REÇU DE PAIEMENT</div>
    </div>

    <table>
        <tr>
            <td><strong>N° Reçu :</strong></td>
            <td class="right">{{ $payment->receipt_number ?: ('PAY-' . $payment->id) }}</td>
        </tr>
        <tr>
            <td><strong>Date :</strong></td>
            <td class="right">{{ $payment->paid_at?->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>Opération concernée :</strong></td>
            <td class="right">
                @if ($payment->payable_type === \App\Models\Sale::class)
                    Facture {{ $payment->payable?->invoice_number }} ({{ $payment->payable?->client?->name ?? 'Client' }})
                @elseif ($payment->payable_type === \App\Models\CustomerDebt::class)
                    Dette {{ $payment->payable?->reference }} ({{ $payment->payable?->client?->name ?? 'Client' }})
                @elseif ($payment->payable_type === \App\Models\Purchase::class)
                    Achat {{ $payment->payable?->reference }} ({{ $payment->payable?->supplier?->name ?? 'Fournisseur' }})
                @endif
            </td>
        </tr>
        <tr>
            <td><strong>Mode de paiement :</strong></td>
            <td class="right">{{ $methodLabel }}</td>
        </tr>
        @if ($payment->transaction_reference)
            <tr>
                <td><strong>Référence transaction :</strong></td>
                <td class="right">{{ $payment->transaction_reference }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>Encaissé / enregistré par :</strong></td>
            <td class="right">{{ $payment->user?->name ?? '—' }}</td>
        </tr>
    </table>

    <div class="amount-box">
        Montant réglé : {{ number_format((int) $payment->amount, 0, ',', ' ') }} FCFA
    </div>

    @if ($payment->payable && isset($payment->payable->balance_due))
        <p style="margin-top: 10px;">
            <strong>Solde restant sur cette opération :</strong>
            {{ number_format((int) $payment->payable->balance_due, 0, ',', ' ') }} FCFA
        </p>
    @endif

    <div class="footer">Document généré par STOCKPRO CLOUD — Merci pour votre confiance.</div>
</body>
</html>
