@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $category->name }}</h2>
                @if ($category->description)
                    <p class="text-xs text-gray-500 mt-0.5">{{ $category->description }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('categories.index') }}" class="text-sm text-gray-600 hover:underline">← Retour aux catégories</a>
                @can('categories.manage')
                    <a href="{{ route('categories.edit', $category) }}"
                       class="inline-flex items-center px-4 py-2 bg-[#101d35] text-white text-xs font-semibold uppercase rounded-md hover:bg-[#172b49]">
                        Modifier
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Fournisseur</th>
                            <th class="px-4 py-3 text-right">Prix d'achat</th>
                            <th class="px-4 py-3 text-right">Prix de vente</th>
                            <th class="px-4 py-3 text-right">Stock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('products.show', $product) }}" class="text-[#101d35] hover:text-[#18bd8b] hover:underline">
                                        {{ $product->designation }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $product->reference ?: '—' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $product->supplier->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($product->purchase_price) }} FCFA</td>
                                <td class="px-4 py-3 text-right font-medium">{{ $fmt($product->sale_price) }} FCFA</td>
                                <td class="px-4 py-3 text-right font-semibold {{ $product->stock_quantity <= 0 ? 'text-red-600' : ($product->stock_quantity <= $product->stock_alert ? 'text-amber-600' : 'text-emerald-700') }}">
                                    {{ $product->stock_quantity }} {{ $product->unit }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun produit dans cette catégorie.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $products->links() }}</div>
        </div>
    </div>
</x-app-layout>
