@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Devis &amp; Factures Proforma</h2>
            <a href="{{ route('quotes.create') }}"
               class="inline-flex items-center px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                + Nouveau devis
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Validité</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Montant</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($quotes as $quote)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-[#101d35]">{{ $quote->reference }}</td>
                                <td class="px-4 py-3">{{ $quote->client->name ?? 'Client comptant' }}</td>
                                <td class="px-4 py-3 text-xs">{{ $quote->valid_until?->format('d/m/Y') ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $quote->status === 'converted' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $quote->status === 'converted' ? 'Converti en vente' : 'Émis' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $fmt($quote->total_amount) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('quotes.show', $quote) }}" class="text-blue-600 hover:underline">Voir</a>
                                    <a href="{{ route('quotes.pdf', $quote) }}" target="_blank" class="text-emerald-700 hover:underline">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun devis enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $quotes->links() }}</div>
        </div>
    </div>
</x-app-layout>
