<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        @page { margin: 24px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1e293b; }
        .meta { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 10px; margin-bottom: 12px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #101d35; color: #fff; padding: 6px; text-align: left; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; }
        .summary { margin-top: 12px; background: #ecfdf5; border-left: 4px solid #18bd8b; padding: 8px 10px; }
    </style>
</head>
<body>
    @include('documents._header', [
        'company'  => $company,
        'docTitle' => mb_strtoupper($report['title']),
        'docRef'   => $periodLabel,
        'docDate'  => now()->format('d/m/Y H:i'),
    ])

    @if (!empty($report['summary']))
        <div class="summary">
            @foreach ($report['summary'] as $label => $val)
                <strong>{{ $label }} :</strong> {{ $val }} &nbsp;&nbsp;
            @endforeach
        </div>
    @endif

    <table class="data" style="margin-top:12px;">
        <thead>
            <tr>
                @foreach ($report['headings'] as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ is_int($cell) ? number_format($cell, 0, ',', ' ') : $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['headings']) }}">Aucune donnée sur cette période.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
