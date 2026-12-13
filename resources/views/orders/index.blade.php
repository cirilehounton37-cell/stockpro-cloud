@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Commandes clients</h2>
            <a href="{{ route('orders.create') }}"
               class="inline-flex items-center px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                + Nouvelle commande client
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Livraison prévue</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Acompte</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-[#101d35]">{{ $order->reference }}</td>
                                <td class="px-4 py-3">{{ $order->client->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs">{{ $order->delivery_date?->format('d/m/Y') ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $order->status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $order->status === 'delivered' ? 'Livrée & Facturée' : 'En attente' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $fmt($order->total_amount) }}</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($order->advance_paid) }}</td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('orders.show', $order) }}" class="text-blue-600 hover:underline">Voir</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucune commande client.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $orders->links() }}</div>
        </div>
    </div>
</x-app-layout>
