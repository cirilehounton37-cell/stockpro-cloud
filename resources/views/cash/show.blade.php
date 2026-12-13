@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Caisse {{ $cashSession->reference }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('cash.index') }}" class="text-sm text-gray-600 hover:underline">← Retour aux caisses</a>
                <a href="{{ route('cash.pdf', $cashSession) }}" target="_blank"
                   class="px-4 py-2 bg-[#101d35] text-white text-xs font-bold uppercase rounded-md hover:bg-[#172b49]">
                    Télécharger Rapport Z (PDF)
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                    <div class="p-3 bg-slate-50 rounded border">
                        <div class="text-xs text-slate-500">Fond initial</div>
                        <div class="text-lg font-bold">{{ $fmt($cashSession->opening_amount) }}</div>
                    </div>
                    <div class="p-3 bg-slate-50 rounded border">
                        <div class="text-xs text-slate-500">Total encaissé (tous modes)</div>
                        <div class="text-lg font-bold text-emerald-700">{{ $fmt($metrics['total_collected']) }}</div>
                    </div>
                    <div class="p-3 bg-slate-50 rounded border">
                        <div class="text-xs text-slate-500">Espèces théoriques attendues</div>
                        <div class="text-lg font-bold text-[#101d35]">{{ $fmt($cashSession->status === 'closed' ? $cashSession->expected_cash_amount : $metrics['expected_cash_amount']) }}</div>
                    </div>
                    <div class="p-3 bg-slate-50 rounded border">
                        <div class="text-xs text-slate-500">Écart de caisse</div>
                        <div class="text-lg font-bold {{ ($cashSession->discrepancy_amount ?? 0) < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                            {{ $cashSession->discrepancy_amount !== null ? (($cashSession->discrepancy_amount > 0 ? '+' : '') . $fmt($cashSession->discrepancy_amount)) : 'Session ouverte' }}
                        </div>
                    </div>
                </div>

                @if (! empty($metrics['by_method']))
                    <div class="pt-3 border-t border-slate-100">
                        <div class="text-xs font-bold uppercase text-slate-500 mb-2">Répartition des encaissements par moyen de paiement</div>
                        <div class="flex flex-wrap gap-3 text-sm">
                            @foreach ($metrics['by_method'] as $code => $amt)
                                <div class="px-3 py-2 rounded-lg bg-slate-100">
                                    <span class="text-slate-600">{{ $methodLabels[$code] ?? $code }} :</span>
                                    <strong class="text-[#101d35]">{{ $fmt($amt) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($cashSession->discrepancy_note)
                    <div class="p-3 rounded bg-amber-50 border border-amber-200 text-sm text-amber-900">
                        <strong>Motif de l'écart :</strong> {{ $cashSession->discrepancy_note }}
                    </div>
                @endif

                @if ($cashSession->status === 'open')
                    <form method="POST" action="{{ route('cash.close', $cashSession) }}"
                          class="pt-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Espèces comptées (FCFA)</label>
                            <input type="number" name="closing_counted_amount" min="0"
                                   value="{{ old('closing_counted_amount', $metrics['expected_cash_amount']) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Justification si écart</label>
                            <input type="text" name="discrepancy_note" value="{{ old('discrepancy_note') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <button type="submit" class="w-full px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-md font-bold text-xs uppercase">
                                Clôturer cette caisse
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 border-b border-gray-100 font-bold text-sm text-[#101d35]">Ventes rattachées ({{ $sales->count() }})</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2.5">Facture</th>
                            <th class="px-4 py-2.5">Client</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5 text-right">Total</th>
                            <th class="px-4 py-2.5 text-right">Encaissé</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($sales as $sale)
                            <tr>
                                <td class="px-4 py-2.5"><a href="{{ route('sales.show', $sale) }}" class="text-blue-600 hover:underline">{{ $sale->invoice_number }}</a></td>
                                <td class="px-4 py-2.5">{{ $sale->client->name ?? 'Client comptant' }}</td>
                                <td class="px-4 py-2.5 text-xs text-gray-500">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $fmt($sale->total_amount) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold">{{ $fmt($sale->amount_paid) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Aucune vente dans cette session.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
