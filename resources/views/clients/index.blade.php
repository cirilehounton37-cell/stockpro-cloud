<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Clients" subtitle="Fichier clients, historique d'achats et soldes à recouvrer" icon="users" color="#06B6D4">
            @can('clients.create')
                <a href="{{ route('imports.index') }}" class="sp-btn-secondary">
                    <x-icon name="file-spreadsheet" class="w-4 h-4 text-[#10B981]" />
                    <span>Importer Excel</span>
                </a>
                <button type="button" @click="$dispatch('open-drawer', 'client-create')" class="sp-btn-primary">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Nouveau client</span>
                </button>
            @endcan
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

            <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap items-end gap-4 mb-6 bg-white p-4 rounded shadow-sm">
                <div class="flex-1 min-w-[200px]">
                    <x-input-label for="q" value="Recherche (nom ou téléphone)" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="request('q')" />
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700 pb-2">
                    <input type="checkbox" name="debt" value="1" @checked(request()->boolean('debt')) class="rounded border-gray-300">
                    Avec dette seulement
                </label>
                <div class="pb-1">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Filtrer
                    </button>
                    <a href="{{ route('clients.index') }}" class="ml-3 text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Nom</th>
                            <th class="px-4 py-3">Téléphone</th>
                            <th class="px-4 py-3">Adresse</th>
                            <th class="px-4 py-3 text-right">Achats</th>
                            <th class="px-4 py-3 text-right">Dette (FCFA)</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($clients as $client)
                            @php $debt = (int) $client->debt; @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $client->name }}</td>
                                <td class="px-4 py-3">{{ $client->phone ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $client->address ?: '—' }}</td>
                                <td class="px-4 py-3 text-right">{{ $client->sales_count }}</td>
                                <td class="px-4 py-3 text-right {{ $debt > 0 ? 'text-red-600 font-medium' : '' }}">
                                    {{ number_format($debt, 0, ',', ' ') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('clients.show', $client) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                        <x-icon name="eye" class="w-4 h-4" /><span>Voir</span>
                                    </a>
                                    @can('clients.manage')
                                        <a href="{{ route('clients.edit', $client) }}" class="ml-3 inline-flex items-center gap-1 text-[#F97316] font-semibold hover:underline">
                                            <x-icon name="pencil" class="w-4 h-4" /><span>Modifier</span>
                                        </a>
                                        <form method="POST" action="{{ route('clients.destroy', $client) }}" class="inline"
                                              onsubmit="return confirm('Supprimer ce client ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ml-3 inline-flex items-center gap-1 text-[#EF4444] font-semibold hover:underline">
                                                <x-icon name="trash-2" class="w-4 h-4" /><span>Supprimer</span>
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun client trouvé.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $clients->links() }}</div>
        </div>
    </div>

    @can('clients.create')
        <x-side-drawer
            name="client-create"
            title="Ajouter un client"
            subtitle="Enregistrez les coordonnées d'un nouveau client"
            icon="users"
            iconColor="#06B6D4"
            maxWidth="w-full md:w-[70vw] lg:w-[44vw] lg:min-w-[540px]"
            :initiallyOpen="$errors->any() && old('_drawer') === 'client_create'"
        >
            <form method="POST" action="{{ route('clients.store') }}"
                  x-data="{ submitting: false }"
                  @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                  class="flex-1 flex flex-col min-h-0">
                @csrf
                <input type="hidden" name="_drawer" value="client_create" />

                <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4 bg-white">
                    @include('clients._form', ['inDrawer' => true])
                </div>

                <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 gap-3">
                    <button type="button" @click="$dispatch('close-drawer', 'client-create')"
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
                        <span x-text="submitting ? 'Enregistrement...' : 'Enregistrer le client'"></span>
                    </button>
                </div>
            </form>
        </x-side-drawer>
    @endcan
</x-app-layout>