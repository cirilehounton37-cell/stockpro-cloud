<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Fournisseurs" subtitle="Partenaires d'approvisionnement et suivi des dettes" icon="factory" color="#EAB308">
            <button type="button" @click="$dispatch('open-drawer', 'supplier-create')" class="sp-btn-primary">
                <x-icon name="plus-circle" class="w-4 h-4" />
                <span>Nouveau fournisseur</span>
            </button>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('suppliers.index') }}" class="flex flex-wrap items-end gap-4 bg-white p-4 rounded-lg shadow-sm">
                <div class="flex-1 min-w-[220px]">
                    <x-input-label for="q" value="Recherche (nom, entreprise, téléphone, email)" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="request('q')" />
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700 pb-2">
                    <input type="checkbox" name="debt" value="1" @checked(request()->boolean('debt')) class="rounded border-gray-300">
                    Avec dette à payer seulement
                </label>
                <div class="pb-1">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-[#101d35] rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#172b49]">
                        Filtrer
                    </button>
                    <a href="{{ route('suppliers.index') }}" class="ml-3 text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Fournisseur</th>
                            <th class="px-4 py-3">Entreprise</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3 text-right">Achats</th>
                            <th class="px-4 py-3 text-right">Total achats</th>
                            <th class="px-4 py-3 text-right">Reste à payer</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($suppliers as $supplier)
                            @php
                                $total = (int) ($supplier->total_purchases ?? 0);
                                $debt = (int) ($supplier->debt ?? 0);
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="text-[#101d35] hover:text-[#18bd8b] hover:underline">
                                        {{ $supplier->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $supplier->company_name ?: '—' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div>{{ $supplier->phone ?: '—' }}</div>
                                    <div>{{ $supplier->email ?: '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">{{ $supplier->purchases_count }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ number_format($total, 0, ',', ' ') }} FCFA</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold {{ $debt > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    {{ number_format($debt, 0, ',', ' ') }} FCFA
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                        <x-icon name="eye" class="w-3.5 h-3.5" /><span>Fiche</span>
                                    </a>
                                    <a href="{{ route('suppliers.edit', $supplier) }}" class="inline-flex items-center gap-1 text-[#F97316] font-semibold hover:underline">
                                        <x-icon name="pencil" class="w-3.5 h-3.5" /><span>Modifier</span>
                                    </a>
                                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline"
                                          onsubmit="return confirm('Supprimer ce fournisseur ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 text-[#EF4444] font-semibold hover:underline">
                                            <x-icon name="trash-2" class="w-3.5 h-3.5" /><span>Supprimer</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucun fournisseur trouvé.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $suppliers->links() }}</div>
        </div>
    </div>

    <x-side-drawer
        name="supplier-create"
        title="Ajouter un fournisseur"
        subtitle="Enregistrez un nouveau fournisseur et ses coordonnées"
        icon="factory"
        iconColor="#F97316"
        maxWidth="w-full md:w-[70vw] lg:w-[44vw] lg:min-w-[540px]"
        :initiallyOpen="$errors->any() && old('_drawer') === 'supplier_create'"
    >
        <form method="POST" action="{{ route('suppliers.store') }}"
              x-data="{ submitting: false }"
              @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
              class="flex-1 flex flex-col min-h-0">
            @csrf
            <input type="hidden" name="_drawer" value="supplier_create" />

            <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4 bg-white">
                @include('suppliers._form', ['inDrawer' => true])
            </div>

            <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 gap-3">
                <button type="button" @click="$dispatch('close-drawer', 'supplier-create')"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold transition">
                    <x-icon name="x" class="w-4 h-4" />
                    <span>Annuler</span>
                </button>
                <button type="submit" :disabled="submitting"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60">
                    <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-show="!submitting" class="inline-flex"><x-icon name="save" class="w-4 h-4" /></span>
                    <span x-text="submitting ? 'Enregistrement...' : 'Enregistrer le fournisseur'"></span>
                </button>
            </div>
        </form>
    </x-side-drawer>
</x-app-layout>
