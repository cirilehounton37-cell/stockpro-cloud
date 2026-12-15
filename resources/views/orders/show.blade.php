@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Commande {{ $order->reference }}</h2>
            <a href="{{ route('orders.index') }}" class="text-sm text-gray-600 hover:underline">← Retour</a>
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
                        <div><strong>Client :</strong> {{ $order->client->name ?? '—' }}</div>
                        <div><strong>Acompte versé :</strong> {{ $fmt($order->advance_paid) }}</div>
                    </div>
                    <div class="text-right">
                        <div><strong>Livraison prévue :</strong> {{ $order->delivery_date?->format('d/m/Y') ?: '—' }}</div>
                        <div><strong>Total :</strong> {{ $fmt($order->total_amount) }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2">Produit</th>
                                <th class="px-4 py-2 text-right">Quantité</th>
                                <th class="px-4 py-2 text-right">PU</th>
                                <th class="px-4 py-2 text-right">Sous-total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-2">{{ $item->product->designation ?? '—' }}</td>
                                    <td class="px-4 py-2 text-right">{{ $item->quantity }}</td>
                                    <td class="px-4 py-2 text-right">{{ $fmt($item->unit_price) }}</td>
                                    <td class="px-4 py-2 text-right font-semibold">{{ $fmt($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($order->status !== 'delivered')
                    <form method="POST" action="{{ route('orders.deliver', $order) }}" class="pt-4 border-t grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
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
                            <label class="block text-xs font-semibold text-gray-700">Total payé (incl. acompte)</label>
                            <input type="number" name="amount_paid" min="{{ $order->advance_paid }}" max="{{ $order->total_amount }}" value="{{ $order->total_amount }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <button type="submit" class="px-4 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">
                            Livrer &amp; Facturer (sortir du stock)
                        </button>
                    </form>
                @elseif ($order->convertedSale)
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded text-sm">
                        Commande livrée : <a href="{{ route('sales.show', $order->convertedSale) }}" class="font-bold underline">{{ $order->convertedSale->invoice_number }}</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
