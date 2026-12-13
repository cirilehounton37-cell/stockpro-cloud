<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Étiquettes code-barres — {{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: {{ ($format ?? 'a4') === 'thermal' ? '4px' : '12px' }}; color: #101d35; }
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
        .thermal-item {
            border: 1px dashed #94a3b8;
            border-radius: 4px;
            padding: 6px 4px;
            text-align: center;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .title { font-size: 10px; font-weight: bold; margin-bottom: 2px; }
        .ref { font-size: 8px; color: #475569; margin-bottom: 4px; }
        .barcode img { max-width: 100%; height: 38px; }
        .barcode img.qr { height: 56px; width: 56px; }
        .code-text { font-family: monospace; font-size: 9px; letter-spacing: 1px; margin-top: 2px; }
        .price { font-size: 12px; font-weight: bold; color: #101d35; margin-top: 4px; }
    </style>
</head>
<body>
    @if (($format ?? 'a4') === 'thermal')
        @foreach ($labels as $item)
            <div class="thermal-item">
                <div class="title">{{ \Illuminate\Support\Str::limit($item['product']->designation, 24) }}</div>
                <div class="ref">
                    @if ($item['product']->reference) Réf: {{ $item['product']->reference }} @endif
                </div>
                <div class="barcode">
                    <img src="{{ $item['uri'] }}" alt="{{ $item['code'] }}" class="{{ ($item['type'] ?? '') === 'QR' ? 'qr' : '' }}">
                </div>
                <div class="code-text">{{ $item['code'] }}</div>
                <div class="price">{{ number_format((int) $item['product']->sale_price, 0, ',', ' ') }} FCFA</div>
            </div>
        @endforeach
    @else
        <div class="header">
            <strong>STOCKPRO CLOUD</strong> — Étiquettes : {{ $title }} ({{ count($labels) }} étiquette{{ count($labels) > 1 ? 's' : '' }})
        </div>

        <table class="grid">
            @foreach ($labels as $i => $item)
                @if ($i % 3 === 0) <tr> @endif
                <td class="label">
                    <div class="title">{{ \Illuminate\Support\Str::limit($item['product']->designation, 28) }}</div>
                    <div class="ref">
                        @if ($item['product']->reference) Réf: {{ $item['product']->reference }} @endif
                        @if ($item['product']->brand) · {{ $item['product']->brand }} @endif
                    </div>
                    <div class="barcode">
                        <img src="{{ $item['uri'] }}" alt="{{ $item['code'] }}" class="{{ ($item['type'] ?? '') === 'QR' ? 'qr' : '' }}">
                    </div>
                    <div class="code-text">{{ $item['code'] }}</div>
                    <div class="price">{{ number_format((int) $item['product']->sale_price, 0, ',', ' ') }} FCFA</div>
                </td>
                @if ($i % 3 === 2)
                    </tr>
                @elseif ($i === count($labels) - 1)
                    @for ($pad = 0; $pad < 2 - ($i % 3); $pad++)
                        <td></td>
                    @endfor
                    </tr>
                @endif
            @endforeach
        </table>
    @endif
</body>
</html>
