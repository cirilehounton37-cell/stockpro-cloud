<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Historique des achats &amp; approvisionnements" subtitle="Réceptions, bons de commande et règlements fournisseurs" icon="truck" color="#F97316">
            <a href="{{ route('purchases.create') }}" class="sp-btn-orange">
                <x-icon name="plus-circle" class="w-4 h-4" />
                <span>Nouvel achat</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('purchases.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 bg-white p-4 rounded shadow-sm">
                <div>
                    <x-input-label for="date_from" value="Du" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="request('date_from')" />
                </div>
                <div>
                    <x-input-label for="date_to" value="Au" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="request('date_to')" />
                </div>
                <div>
                    <x-input-label for="status" value="Statut" />
                    <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        <option value="received" @selected(request('status') == 'received')>Reçu</option>
                        <option value="cancelled" @selected(request('status') == 'cancelled')>Annulé</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="supplier_id" value="Fournisseur" />
                    <select id="supplier_id" name="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-1 md:col-span-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Filtrer
                    </button>
                    <a href="{{ route('purchases.index') }}" class="ml-3 text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Fournisseur</th>
                            <th class="px-4 py-3">Acheteur</th>
                            <th class="px-4 py-3 text-right">Total (FCFA)</th>
                            <th class="px-4 py-3 text-right">Reste à payer</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($purchases as $purchase)
                            <tr>
                                <td class="px-4 py-3">{{ $purchase->reference }}</td>
                                <td class="px-4 py-3">{{ $purchase->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $purchase->supplier->name ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $purchase->buyer->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($purchase->total_amount, 0, ',', ' ') }}</td>
                                <td class="px-4 py-3 text-right {{ $purchase->status === 'received' && $purchase->balance_due > 0 ? 'text-red-600 font-medium' : '' }}">
                                    {{ number_format($purchase->balance_due, 0, ',', ' ') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($purchase->status === 'received')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800">Reçu</span>
                                    @elseif ($purchase->status === 'ordered')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800">Bon de commande</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Annulé</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('purchases.show', $purchase) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                        <x-icon name="eye" class="w-4 h-4" /><span>Voir</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">Aucun achat trouvé.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $purchases->links() }}</div>
        </div>
    </div>
</x-app-layout>