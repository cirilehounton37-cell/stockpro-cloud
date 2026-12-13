<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Multi-magasins &amp; Transferts de stock" subtitle="Gestion des dépôts et bons de transfert PDF" icon="store" color="#06B6D4">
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

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <form method="POST" action="{{ route('stores.store') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#101d35]">Ajouter un magasin / dépôt</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <input type="text" name="name" required placeholder="Nom du magasin (ex. : Boutique Cotonou)" class="rounded-md border-gray-300 text-sm">
                        <input type="text" name="code" placeholder="Code (ex. : MAG-02)" class="rounded-md border-gray-300 text-sm">
                        <input type="text" name="address" placeholder="Adresse" class="rounded-md border-gray-300 text-sm">
                        <input type="text" name="phone" placeholder="Téléphone" class="rounded-md border-gray-300 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-[#101d35] text-white rounded-md text-xs font-bold uppercase">Créer le magasin</button>
                </form>

                <form method="POST" action="{{ route('stores.transfer') }}" class="bg-white shadow-sm sm:rounded-lg p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#101d35]">Transférer du stock entre magasins</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div>
                            <label class="block text-xs text-gray-600">Origine</label>
                            <select name="from_store_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                @foreach ($stores as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-600">Destination</label>
                            <select name="to_store_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                @foreach ($stores as $st)
                                    <option value="{{ $st->id }}" @selected(!$st->is_default)>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-600">Produit</label>
                            <select name="product_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->designation }} (Total : {{ $p->stock_quantity }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-600">Quantité à transférer</label>
                            <input type="number" name="quantity" min="1" value="1" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                    </div>
                    <div class="flex gap-2 items-center">
                        <input type="text" name="notes" placeholder="Motif / Remarque" class="flex-1 rounded-md border-gray-300 text-sm">
                        <button type="submit" class="px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md text-xs font-bold uppercase">Transférer</button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 border-b font-bold text-sm text-[#101d35]">Répartition actuelle des stocks par magasin</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2.5">Magasin</th>
                            <th class="px-4 py-2.5">Produit</th>
                            <th class="px-4 py-2.5 text-right">Quantité en rayon</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($storeStocks as $ss)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $ss->store->name ?? '—' }}</td>
                                <td class="px-4 py-2">{{ $ss->product->designation ?? '—' }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ $ss->quantity }} {{ $ss->product->unit ?? '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">Aucun stock réparti.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 border-b font-bold text-sm text-[#101d35]">Derniers transferts inter-magasins</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2.5">Référence</th>
                            <th class="px-4 py-2.5">De → Vers</th>
                            <th class="px-4 py-2.5">Produits</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5 text-right">Bon PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($transfers as $trf)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $trf->reference }}</td>
                                <td class="px-4 py-2">{{ $trf->fromStore->name ?? '—' }} → {{ $trf->toStore->name ?? '—' }}</td>
                                <td class="px-4 py-2 text-xs">
                                    @foreach ($trf->items as $it)
                                        {{ $it->product->designation ?? '—' }} ({{ $it->quantity }})
                                    @endforeach
                                </td>
                                <td class="px-4 py-2 text-xs text-gray-500">{{ $trf->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('stores.transfers.pdf', $trf) }}" target="_blank" class="text-emerald-700 hover:underline font-semibold">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Aucun transfert enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
