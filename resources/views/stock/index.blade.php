@php
    $typeLabels = [
        'IN'     => ['Entrée', 'bg-green-100 text-green-800'],
        'OUT'    => ['Sortie', 'bg-red-100 text-red-800'],
        'ADJUST' => ['Ajustement', 'bg-amber-100 text-amber-800'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Mouvements &amp; Valorisation du stock" subtitle="Entrées, sorties, ajustements et bons de mouvement PDF" icon="warehouse" color="#06B6D4">
            @can('stock.adjust')
                <a href="{{ route('inventory.index') }}" class="sp-btn-secondary">
                    <x-icon name="clipboard-list" class="w-4 h-4 text-[#06B6D4]" />
                    <span>Inventaire complet</span>
                </a>
                <a href="{{ route('stock.adjust') }}" class="sp-btn-dark">
                    <x-icon name="pencil" class="w-4 h-4 text-[#F97316]" />
                    <span>Ajuster un produit</span>
                </a>
            @endcan
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            @if (isset($valuation))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow-sm p-4 border border-slate-200 border-l-4 border-l-[#8B5CF6]">
                        <div class="flex items-center justify-between"><span class="text-xs text-slate-500 uppercase font-semibold">Produits actifs</span><x-icon name="package" class="w-4 h-4 text-[#8B5CF6]" /></div>
                        <div class="mt-1 text-2xl font-extrabold text-[#14213D]">{{ number_format($valuation['total_products'], 0, ',', ' ') }}</div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-4 border border-slate-200 border-l-4 border-l-[#06B6D4]">
                        <div class="flex items-center justify-between"><span class="text-xs text-slate-500 uppercase font-semibold">Unités en stock</span><x-icon name="layers" class="w-4 h-4 text-[#06B6D4]" /></div>
                        <div class="mt-1 text-2xl font-extrabold text-[#06B6D4]">{{ number_format($valuation['total_units'], 0, ',', ' ') }}</div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-4 border border-slate-200 border-l-4 border-l-[#2563EB]">
                        <div class="flex items-center justify-between"><span class="text-xs text-slate-500 uppercase font-semibold">Valeur stock (achat)</span><x-icon name="wallet" class="w-4 h-4 text-[#2563EB]" /></div>
                        <div class="mt-1 text-2xl font-extrabold text-[#14213D]">{{ number_format($valuation['cost_value'], 0, ',', ' ') }} FCFA</div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-4 border border-slate-200 border-l-4 border-l-[#10B981]">
                        <div class="flex items-center justify-between"><span class="text-xs text-slate-500 uppercase font-semibold">Valeur stock (vente)</span><x-icon name="trending-up" class="w-4 h-4 text-[#10B981]" /></div>
                        <div class="mt-1 text-2xl font-extrabold text-[#10B981]">{{ number_format($valuation['sale_value'], 0, ',', ' ') }} FCFA</div>
                    </div>
                </div>
            @endif

            <form method="GET" action="{{ route('stock.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 bg-white p-4 rounded shadow-sm">
                <div>
                    <x-input-label for="product_id" value="Produit" />
                    <select id="product_id" name="product_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>{{ $product->designation }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="type" value="Type" />
                    <select id="type" name="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        <option value="IN" @selected(request('type') == 'IN')>Entrée</option>
                        <option value="OUT" @selected(request('type') == 'OUT')>Sortie</option>
                        <option value="ADJUST" @selected(request('type') == 'ADJUST')>Ajustement</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="date_from" value="Du" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="request('date_from')" />
                </div>
                <div>
                    <x-input-label for="date_to" value="Au" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="request('date_to')" />
                </div>
                <div class="col-span-1 md:col-span-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Filtrer
                    </button>
                    <a href="{{ route('stock.index') }}" class="ml-3 text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3 text-right">Variation</th>
                            <th class="px-4 py-3 text-right">Avant</th>
                            <th class="px-4 py-3 text-right">Après</th>
                            <th class="px-4 py-3">Motif</th>
                            <th class="px-4 py-3">Utilisateur</th>
                            <th class="px-4 py-3 text-right">Bon PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($movements as $m)
                            @php
                                $label = $typeLabels[$m->type] ?? [$m->type, 'bg-gray-100 text-gray-800'];
                                $diff = (int) $m->quantity_after - (int) $m->quantity_before;
                            @endphp
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($m->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $m->product_name }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $label[1] }}">{{ $label[0] }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium {{ $diff > 0 ? 'text-green-700' : ($diff < 0 ? 'text-red-600' : '') }}">
                                    {{ $diff > 0 ? '+' : '' }}{{ $diff }} {{ $m->product_unit }}
                                </td>
                                <td class="px-4 py-3 text-right">{{ $m->quantity_before }}</td>
                                <td class="px-4 py-3 text-right">{{ $m->quantity_after }}</td>
                                <td class="px-4 py-3">{{ $m->reason ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $m->user_name ?: '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('stock.voucher', $m->id) }}" target="_blank" class="text-blue-600 hover:underline">Bon PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">Aucun mouvement trouvé.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $movements->links() }}</div>
        </div>
    </div>
</x-app-layout>