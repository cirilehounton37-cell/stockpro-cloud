<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Inventaire physique multi-produits" subtitle="Comptage complet ou par catégorie et procès-verbal PDF" icon="clipboard-list" color="#06B6D4">
            <a href="{{ route('stock.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Mouvements</span>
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

            <form method="POST" action="{{ route('inventory.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="text-base font-bold text-[#101d35]">Démarrer une feuille de comptage d'inventaire</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Périmètre (catégorie)</label>
                        <select name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">Tous les produits de l'entreprise</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Notes (optionnel)</label>
                        <input type="text" name="notes" placeholder="Ex. : Inventaire mensuel décembre"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                    <div>
                        <button type="submit"
                                class="w-full px-4 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                            Créer la feuille d'inventaire
                        </button>
                    </div>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Périmètre</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Lignes</th>
                            <th class="px-4 py-3">Créé par</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($sessions as $inv)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-[#101d35]">{{ $inv->reference }}</td>
                                <td class="px-4 py-3">{{ $inv->category->name ?? 'Catalogue complet' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $inv->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $inv->status === 'completed' ? 'Validé' : 'Brouillon en cours' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">{{ $inv->items_count }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $inv->creator->name ?? '—' }} · {{ $inv->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('inventory.show', $inv) }}" class="text-blue-600 hover:underline">Ouvrir / Compter</a>
                                    <a href="{{ route('inventory.pdf', $inv) }}" target="_blank" class="text-emerald-700 hover:underline">PV PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucune session d'inventaire.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $sessions->links() }}</div>
        </div>
    </div>
</x-app-layout>
