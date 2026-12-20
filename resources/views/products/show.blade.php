@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $margin = (int) $product->sale_price - (int) $product->purchase_price;
    $stockValueCost = (int) $product->stock_quantity * (int) $product->purchase_price;
    $stockValueSale = (int) $product->stock_quantity * (int) $product->sale_price;
    $typeLabels = [
        'IN'     => ['Entrée', 'bg-green-100 text-green-800'],
        'OUT'    => ['Sortie', 'bg-red-100 text-red-800'],
        'ADJUST' => ['Ajustement', 'bg-amber-100 text-amber-800'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header :title="$product->designation" subtitle="Fiche produit, code-barres, étiquettes et historique des mouvements" icon="package" color="#8B5CF6">
            <a href="{{ route('products.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Produits</span>
            </a>
            @can('products.manage')
                @php
                    $editPayloadShow = [
                        'id'                   => $product->id,
                        'designation'          => $product->designation,
                        'category_id'          => $product->category_id,
                        'subcategory'          => $product->subcategory,
                        'brand'                => $product->brand,
                        'reference'            => $product->reference,
                        'description'          => $product->description,
                        'barcode'              => $product->barcode,
                        'barcode_type'         => $product->barcode_type ?? 'AUTO',
                        'purchase_price'       => (int) $product->purchase_price,
                        'sale_price'           => (int) $product->sale_price,
                        'promo_price'          => $product->promo_price !== null ? (int) $product->promo_price : null,
                        'stock_quantity'       => (int) $product->stock_quantity,
                        'stock_alert'          => (int) $product->stock_alert,
                        'unit'                 => $product->unit,
                        'store_id'             => $product->store_id,
                        'supplier_id'          => $product->supplier_id,
                        'secondary_unit'       => $product->secondary_unit,
                        'unit_conversion_rate' => (int) ($product->unit_conversion_rate ?? 1),
                        'secondary_unit_price' => $product->secondary_unit_price !== null ? (int) $product->secondary_unit_price : null,
                        'purchase_date'        => $product->purchase_date?->format('Y-m-d'),
                        'expiry_date'          => $product->expiry_date?->format('Y-m-d'),
                        'warranty_months'      => (int) ($product->warranty_months ?? 0),
                        'created_at_formatted' => $product->created_at?->format('d/m/Y') ?? '',
                        'photo_url'            => $product->photo_path ? app(\App\Services\TenantStorageService::class)->mediaUrl($product->photo_path) : null,
                    ];
                @endphp
                <button type="button" @click="$dispatch('open-product-edit', @js($editPayloadShow))" class="sp-btn-orange">
                    <x-icon name="pencil" class="w-4 h-4" />
                    <span>Modifier</span>
                </button>
            @endcan
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-3 text-sm">
                    <div class="flex items-start gap-4">
                        @if ($product->photo_path)
                            <img src="{{ app(\App\Services\TenantStorageService::class)->mediaUrl($product->photo_path) }}" alt="{{ $product->designation }}" class="h-28 w-28 rounded-lg object-cover shrink-0 border border-gray-200" />
                        @endif
                        <div class="space-y-1.5">
                            <h3 class="text-lg font-bold text-[#101d35]">{{ $product->designation }}</h3>
                            <div class="text-gray-600">
                                <strong>Catégorie :</strong> {{ $product->category->name ?? '—' }} ·
                                <strong>Marque :</strong> {{ $product->brand ?: '—' }} ·
                                <strong>Fournisseur :</strong> {{ $product->supplier->name ?? '—' }}
                            </div>
                            <div class="text-gray-600">
                                <strong>Référence :</strong> {{ $product->reference ?: '—' }} ·
                                <strong>Code-barres :</strong> {{ $product->barcode ?: '—' }}
                                @if ($product->barcode_type)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[11px] font-mono">{{ $product->barcode_type }}</span>
                                @endif
                            </div>
                            @if ($product->secondary_unit && $product->unit_conversion_rate > 1)
                                <div class="text-xs text-emerald-700 font-semibold">
                                    Conversion : 1 {{ $product->secondary_unit }} = {{ $product->unit_conversion_rate }} {{ $product->unit }}
                                </div>
                            @endif
                            @if ($barcodeSvg)
                                <div class="pt-2 flex flex-wrap items-center gap-4">
                                    <div class="bg-white border border-slate-200 rounded-lg p-2 inline-block">
                                        <img src="{{ $barcodeSvg }}" alt="{{ $product->barcode ?: $product->reference }}" class="h-10">
                                    </div>
                                    <form method="GET" action="{{ route('products.labels', $product) }}" target="_blank" class="flex flex-wrap items-center gap-2">
                                        <select name="count" class="rounded-md border-gray-300 text-xs py-1.5">
                                            <option value="1">1 étiquette</option>
                                            <option value="6">6 étiquettes</option>
                                            <option value="12" selected>12 étiquettes</option>
                                            <option value="24">24 étiquettes</option>
                                            <option value="36">36 étiquettes</option>
                                            <option value="60">60 étiquettes</option>
                                        </select>
                                        <select name="format" class="rounded-md border-gray-300 text-xs py-1.5">
                                            <option value="a4" selected>Planche A4</option>
                                            <option value="thermal">Rouleau thermique (58mm)</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] text-xs font-bold uppercase">
                                            Imprimer étiquettes PDF
                                        </button>
                                    </form>
                                </div>
                            @endif
                            @if ($product->description)
                                <p class="text-gray-700 pt-1">{{ $product->description }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Stock disponible</div>
                        <div class="text-xl font-bold {{ $product->stock_quantity <= 0 ? 'text-red-600' : ($product->stock_quantity <= $product->stock_alert ? 'text-amber-600' : 'text-emerald-700') }}">
                            {{ $product->stock_quantity }} {{ $product->unit }}
                        </div>
                        <div class="text-xs text-gray-500">Seuil alerte : {{ $product->stock_alert }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Marge unitaire</div>
                        <div class="text-xl font-bold {{ $margin >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $fmt($margin) }} FCFA
                        </div>
                        <div class="text-xs text-gray-500">Achat : {{ $fmt($product->purchase_price) }} · Vente : {{ $fmt($product->sale_price) }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Valeur stock (coût)</div>
                        <div class="text-base font-bold text-[#101d35]">{{ $fmt($stockValueCost) }} FCFA</div>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Valeur stock (vente)</div>
                        <div class="text-base font-bold text-[#18bd8b]">{{ $fmt($stockValueSale) }} FCFA</div>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-800">Historique des mouvements de stock</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3 text-right">Variation</th>
                            <th class="px-4 py-3 text-right">Avant</th>
                            <th class="px-4 py-3 text-right">Après</th>
                            <th class="px-4 py-3">Motif</th>
                            <th class="px-4 py-3">Utilisateur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($movements as $m)
                            @php
                                $label = $typeLabels[$m->type] ?? [$m->type, 'bg-gray-100 text-gray-800'];
                                $diff = (int) $m->quantity_after - (int) $m->quantity_before;
                            @endphp
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $label[1] }}">{{ $label[0] }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium {{ $diff > 0 ? 'text-green-700' : ($diff < 0 ? 'text-red-600' : '') }}">
                                    {{ $diff > 0 ? '+' : '' }}{{ $diff }} {{ $product->unit }}
                                </td>
                                <td class="px-4 py-3 text-right">{{ $m->quantity_before }}</td>
                                <td class="px-4 py-3 text-right">{{ $m->quantity_after }}</td>
                                <td class="px-4 py-3">{{ $m->reason ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $m->user->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucun mouvement enregistré pour ce produit.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $movements->links() }}</div>
        </div>
    </div>

    @can('products.manage')
        @include('products._edit-drawer-form', ['editReturnTo' => 'show'])
    @endcan
</x-app-layout>
