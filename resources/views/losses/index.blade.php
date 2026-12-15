@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Pertes, casses & produits endommagés" subtitle="Suivi des pertes physiques et impact sur le bénéfice net" icon="alert-triangle" color="#EF4444">
            <a href="{{ route('stock.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Stock</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('losses.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="text-base font-bold text-[#101d35]">Déclarer une perte (déduite du stock et du bénéfice net)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700">Produit</label>
                        <select name="product_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">Choisir un produit...</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->designation }} (stock : {{ $p->stock_quantity }} {{ $p->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Type de perte</label>
                        <select name="type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            @foreach ($types as $k => $label)
                                <option value="{{ $k }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Quantité perdue</label>
                        <input type="number" name="quantity" min="1" value="1" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Date</label>
                        <input type="date" name="loss_date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                </div>
                <div class="flex flex-wrap items-end gap-4">
                    <div class="flex-1 min-w-[240px]">
                        <label class="block text-xs font-semibold text-gray-700">Motif détaillé</label>
                        <input type="text" name="reason" required placeholder="Ex. : Écran fissuré lors de la manutention"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-md font-bold text-xs uppercase tracking-widest">
                        Enregistrer la perte
                    </button>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-4">
                <form method="GET" class="flex flex-wrap items-center gap-3 text-sm">
                    <select name="type" class="rounded-md border-gray-300 text-sm">
                        <option value="">Tous types</option>
                        @foreach ($types as $k => $label)
                            <option value="{{ $k }}" @selected(request('type') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-md border-gray-300 text-sm">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-md border-gray-300 text-sm">
                    <button type="submit" class="px-3 py-2 bg-[#101d35] text-white rounded-md text-xs font-bold uppercase">Filtrer</button>
                </form>
                <div class="text-sm font-bold text-red-700">Total pertes valorisées : {{ $fmt($totalLossValue) }}</div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3 text-right">Quantité</th>
                            <th class="px-4 py-3 text-right">Valeur perte (PA)</th>
                            <th class="px-4 py-3">Motif</th>
                            <th class="px-4 py-3">Déclaré par</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($losses as $loss)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap">{{ $loss->loss_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 font-medium text-[#101d35]">{{ $loss->product->designation ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs">{{ $types[$loss->type] ?? $loss->type }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $loss->quantity }}</td>
                                <td class="px-4 py-3 text-right font-bold text-red-600">{{ $fmt($loss->loss_value) }}</td>
                                <td class="px-4 py-3">{{ $loss->reason }}</td>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ $loss->user->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucune perte enregistrée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $losses->links() }}</div>
        </div>
    </div>
</x-app-layout>
