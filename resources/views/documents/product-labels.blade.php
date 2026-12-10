<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Étiquettes code-barres — {{ $product->designation }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 12px; color: #101d35; }
        .header { font-size: 11px; color: #64748b; margin-bottom: 10px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 8px; }
        td.label {
            width: 33.33%;
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            padding: 8px 6px;
            text-align: center;
            vertical-align: middle;
        }
        .title { font-size: 10px; font-weight: bold; margin-bottom: 2px; }
        .ref { font-size: 8px; color: #475569; margin-bottom: 4px; }
        .barcode img { max-width: 100%; height: 38px; }
        .code-text { font-family: monospace; font-size: 9px; letter-spacing: 1px; margin-top: 2px; }
        .price { font-size: 12px; font-weight: bold; color: #101d35; margin-top: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <strong>STOCKPRO CLOUD</strong> — Étiquettes : {{ $product->designation }} ({{ $count }} exemplaire{{ $count > 1 ? 's' : '' }})
    </div>

    <table class="grid">
        @for ($i = 0; $i < $count; $i++)
            @if ($i % 3 === 0) <tr> @endif
            <td class="label">
                <div class="title">{{ \Illuminate\Support\Str::limit($product->designation, 28) }}</div>
                <div class="ref">
                    @if ($product->reference) Réf: {{ $product->reference }} @endif
                    @if ($product->brand) · {{ $product->brand }} @endif
                </div>
                <div class="barcode">
                    <img src="{{ $barcodeDataUri }}" alt="{{ $code }}">
                </div>
                <div class="code-text">{{ $code }}</div>
                <div class="price">{{ number_format((int) $product->sale_price, 0, ',', ' ') }} FCFA</div>
            </td>
            @if ($i % 3 === 2)
                </tr>
            @elseif ($i === $count - 1)
                @for ($pad = 0; $pad < 2 - ($i % 3); $pad++)
                    <td></td>
                @endfor
                </tr>
            @endif
        @endfor
    </table>
</body>
</html>
