<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Promotions automatiques" subtitle="Règles de remises appliquées automatiquement en caisse" icon="badge-percent" color="#EC4899">
            <a href="{{ route('sales.create') }}" class="sp-btn-primary">
                <x-icon name="shopping-cart" class="w-4 h-4" />
                <span>Ouvrir la caisse</span>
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

            <form method="POST" action="{{ route('promotions.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="text-sm font-bold text-[#101d35]">Créer une règle de promotion (appliquée automatiquement en caisse)</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700">Nom de l'offre *</label>
                        <input type="text" name="name" required placeholder="Ex. : Promo Fin d'année -10%" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Produit ciblé (optionnel)</label>
                        <select name="product_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Tous produits</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->designation }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Catégorie ciblée (optionnel)</label>
                        <select name="category_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Toutes catégories</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Type de remise</label>
                        <select name="discount_type" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="percent">Pourcentage (%)</option>
                            <option value="fixed">Montant fixe / unité (FCFA)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Valeur (% ou FCFA) *</label>
                        <input type="number" name="discount_value" min="1" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Quantité min.</label>
                        <input type="number" name="min_quantity" min="1" value="1" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Début</label>
                            <input type="date" name="starts_at" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Fin</label>
                            <input type="date" name="ends_at" value="{{ now()->addDays(30)->format('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 text-xs">
                        </div>
                    </div>
                </div>
                <button type="submit" class="px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">Créer la promotion</button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Offre</th>
                            <th class="px-4 py-3">Cible</th>
                            <th class="px-4 py-3">Remise</th>
                            <th class="px-4 py-3">Période</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($promotions as $promo)
                            <tr>
                                <td class="px-4 py-2.5 font-medium">{{ $promo->name }}</td>
                                <td class="px-4 py-2.5 text-xs">
                                    {{ $promo->product->designation ?? ($promo->category->name ?? 'Toute la boutique') }}
                                    (min {{ $promo->min_quantity }})
                                </td>
                                <td class="px-4 py-2.5 font-bold text-emerald-700">
                                    {{ $promo->discount_type === 'percent' ? "-{$promo->discount_value} %" : '-' . number_format($promo->discount_value, 0, ',', ' ') . ' FCFA/u' }}
                                </td>
                                <td class="px-4 py-2.5 text-xs">{{ $promo->starts_at->format('d/m/Y') }} → {{ $promo->ends_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $promo->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $promo->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('promotions.toggle', $promo) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-blue-600 hover:underline text-xs">{{ $promo->is_active ? 'Désactiver' : 'Activer' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucune promotion configurée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $promotions->links() }}</div>
        </div>
    </div>
</x-app-layout>
