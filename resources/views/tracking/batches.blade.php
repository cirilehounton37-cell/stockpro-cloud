<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Lots & Dates de péremption" subtitle="Surveillance des lots proches de l'expiration" icon="calendar" color="#F97316">
            <a href="{{ route('products.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Produits</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('tracking.batches.store') }}" class="bg-white shadow-sm rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                <h3 class="text-sm font-bold text-[#101d35]">Enregistrer un lot avec date de péremption</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-sm">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700">Produit *</label>
                        <select name="product_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Choisir...</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->designation }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">N° Lot *</label>
                        <input type="text" name="batch_number" required placeholder="LOT-2026-01" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Quantité</label>
                        <input type="number" name="quantity" min="0" value="1" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Date d'expiration *</label>
                        <input type="date" name="expiry_date" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                </div>
                <button type="submit" class="px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">Enregistrer le lot</button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">N° Lot</th>
                            <th class="px-4 py-3 text-right">Quantité</th>
                            <th class="px-4 py-3">Expiration</th>
                            <th class="px-4 py-3">État</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($batches as $b)
                            @php
                                $expired = $b->expiry_date->lt($today);
                                $expSoon = !$expired && $b->expiry_date->lte($soon);
                            @endphp
                            <tr class="{{ $expired ? 'bg-red-50' : ($expSoon ? 'bg-amber-50' : '') }}">
                                <td class="px-4 py-2.5 font-medium">{{ $b->product->designation ?? '—' }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $b->batch_number }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $b->quantity }}</td>
                                <td class="px-4 py-2.5">{{ $b->expiry_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 text-xs font-bold {{ $expired ? 'text-red-700' : ($expSoon ? 'text-amber-700' : 'text-emerald-700') }}">
                                    {{ $expired ? 'Périmé' : ($expSoon ? 'Expire bientôt (< 30 j)' : 'Valide') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucun lot enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $batches->links() }}</div>
        </div>
    </div>
</x-app-layout>
