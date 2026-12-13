<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Catégories de produits" subtitle="Classement et organisation de votre catalogue" icon="tags" color="#8B5CF6">
            @can('categories.manage')
                <a href="{{ route('categories.create') }}" class="sp-btn-violet">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Nouvelle catégorie</span>
                </a>
            @endcan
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

            <form method="GET" action="{{ route('categories.index') }}" class="flex flex-wrap items-end gap-4 bg-white p-4 rounded-lg shadow-sm">
                <div class="flex-1 min-w-[220px]">
                    <x-input-label for="q" value="Rechercher une catégorie" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="request('q')" placeholder="Nom, slug ou description..." />
                </div>
                <div class="flex items-center gap-3 pb-0.5">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-[#101d35] rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#172b49]">
                        Filtrer
                    </button>
                    <a href="{{ route('categories.index') }}" class="text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Nom</th>
                            <th class="px-4 py-3">Slug</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3 text-right">Produits</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($categories as $category)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('categories.show', $category) }}" class="text-[#101d35] hover:text-[#18bd8b] hover:underline">
                                        {{ $category->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-gray-500">{{ $category->slug }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $category->description ?: '—' }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $category->products_count }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('categories.show', $category) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                        <x-icon name="eye" class="w-3.5 h-3.5" /><span>Produits</span>
                                    </a>
                                    @can('categories.manage')
                                        <a href="{{ route('categories.edit', $category) }}" class="inline-flex items-center gap-1 text-[#F97316] font-semibold hover:underline">
                                            <x-icon name="pencil" class="w-3.5 h-3.5" /><span>Modifier</span>
                                        </a>
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 text-[#EF4444] font-semibold hover:underline">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5" /><span>Supprimer</span>
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">Aucune catégorie trouvée.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $categories->links() }}</div>
        </div>
    </div>
</x-app-layout>
