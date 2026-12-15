@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Devis {{ $quote->reference }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('quotes.index') }}" class="text-sm text-gray-600 hover:underline">← Retour</a>
                <a href="{{ route('quotes.pdf', $quote) }}" target="_blank" class="px-4 py-2 bg-[#101d35] text-white text-xs font-bold uppercase rounded-md">Devis PDF</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <div class="flex flex-wrap justify-between gap-4 text-sm">
                    <div>
                        <div><strong>Client :</strong> {{ $quote->client->name ?? 'Client comptant' }}</div>
                        <div><strong>Créé par :</strong> {{ $quote->user->name ?? '—' }} le {{ $quote->created_at->format('d/m/Y') }}</div>
                    </div>
                    <div class="text-right">
                        <div><strong>Statut :</strong> {{ $quote->status === 'converted' ? 'Converti en vente' : 'En attente' }}</div>
                        <div><strong>Valable jusqu'au :</strong> {{ $quote->valid_until?->format('d/m/Y') ?: '—' }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2">Produit</th>
                                <th class="px-4 py-2 text-right">Qté</th>
                                <th class="px-4 py-2 text-right">PU</th>
                                <th class="px-4 py-2 text-right">Remise</th>
                                <th class="px-4 py-2 text-right">Sous-total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($quote->items as $item)
                                <tr>
                                    <td class="px-4 py-2">{{ $item->product->designation ?? '—' }}</td>
                                    <td class="px-4 py-2 text-right">{{ $item->quantity }}</td>
                                    <td class="px-4 py-2 text-right">{{ $fmt($item->unit_price) }}</td>
                                    <td class="px-4 py-2 text-right">{{ $fmt($item->discount) }}</td>
                                    <td class="px-4 py-2 text-right font-semibold">{{ $fmt($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-right text-lg font-extrabold text-[#101d35]">Total : {{ $fmt($quote->total_amount) }}</div>

                @if ($quote->status !== 'converted')
                    <form method="POST" action="{{ route('quotes.convert', $quote) }}" class="pt-4 border-t grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Moyen de paiement</label>
                            <select name="payment_method" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                @forelse ($paymentMethods as $pm)
                                    <option value="{{ $pm->code }}">{{ $pm->name }}</option>
                                @empty
                                    <option value="cash">Espèces</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Montant encaissé (FCFA)</label>
                            <input type="number" name="amount_paid" min="0" max="{{ $quote->total_amount }}" value="{{ $quote->total_amount }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <button type="submit" class="px-4 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">
                            Convertir en facture de vente
                        </button>
                    </form>
                @elseif ($quote->convertedSale)
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded text-sm">
                        Converti en facture : <a href="{{ route('sales.show', $quote->convertedSale) }}" class="font-bold underline">{{ $quote->convertedSale->invoice_number }}</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
