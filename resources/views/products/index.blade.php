<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Catalogue Produits" subtitle="Articles, photos, codes-barres, prix et niveaux de stock" icon="package" color="#8B5CF6">
            <a href="{{ route('products.export-excel') }}" class="sp-btn-primary">
                <x-icon name="download" class="w-4 h-4" />
                <span>Exporter Excel</span>
            </a>
            @can('products.manage')
                <a href="{{ route('imports.index') }}" class="sp-btn-secondary">
                    <x-icon name="upload" class="w-4 h-4 text-[#10B981]" />
                    <span>Importer Excel</span>
                </a>
                <button type="button" @click="$dispatch('open-drawer', 'product-create')" class="sp-btn-violet">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Nouveau produit</span>
                </button>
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

            <form method="GET" action="{{ route('products.index') }}"
                  x-data="productsIndexScanner({
                      lookupUrl: @js(route('api.products.by-barcode')),
                      createUrl: @js(route('products.create')),
                      canManage: @js(auth()->user()->can('products.manage')),
                  })"
                  x-init="init()"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 bg-white p-4 rounded-lg shadow-sm items-end">
                <div class="sm:col-span-2">
                    <x-input-label for="search" value="Recherche (nom, marque, réf., code-barres)" />
                    <div class="mt-1 flex gap-2">
                        <x-text-input id="search" name="search" type="text" class="block w-full" :value="request('search')" />
                        <button type="button" @click="toggleCamera()"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition"
                                :class="cameraOpen ? 'bg-[#EF4444] text-white hover:bg-[#DC2626]' : 'bg-[#8B5CF6] text-white hover:bg-[#7C3AED]'">
                            <x-icon name="scan-barcode" class="w-4 h-4" />
                            <span x-text="cameraOpen ? 'Arrêter' : 'Scanner'"></span>
                        </button>
                    </div>
                </div>

                <div x-show="cameraOpen || scanMessage" x-cloak class="sm:col-span-2 lg:col-span-6 space-y-2">
                    <div x-show="scanMessage" class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
                        <span x-text="scanMessage"></span>
                        <button type="button" x-show="missingCreateCode"
                                @click="$dispatch('prefill-create-barcode', missingCreateCode); $dispatch('open-drawer', 'product-create')"
                                class="px-3 py-1 rounded bg-[#101d35] text-white font-bold hover:bg-[#172b49]">
                            + Créer un produit avec ce code
                        </button>
                    </div>
                    <div x-show="cameraOpen" class="bg-[#101d35] text-white rounded-xl p-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-[#42dfad]">Scanner un code-barres pour rechercher ou créer le produit</span>
                            <div class="flex items-center gap-2">
                                <select x-show="cameras.length > 1" x-model="selectedCameraId" @change="restartCamera()"
                                        class="rounded bg-[#172b49] border border-white/20 text-white text-xs py-1 px-2">
                                    <template x-for="cam in cameras" :key="cam.deviceId">
                                        <option :value="cam.deviceId" x-text="cam.label"></option>
                                    </template>
                                </select>
                                <button type="button" @click="stopCamera()" class="px-2.5 py-1 rounded bg-red-600 hover:bg-red-700 font-semibold">Fermer</button>
                            </div>
                        </div>
                        <div x-show="cameraError" class="p-2 rounded bg-red-500/20 border border-red-400 text-red-100 text-xs" x-text="cameraError"></div>
                        <div class="max-w-sm mx-auto rounded-lg overflow-hidden bg-black aspect-video">
                            <video x-ref="indexVideoEl" class="w-full h-full object-cover" autoplay muted playsinline></video>
                        </div>
                    </div>
                </div>
                <div>
                    <x-input-label for="category_id" value="Catégorie" />
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Toutes</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="supplier_id" value="Fournisseur" />
                    <select id="supplier_id" name="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Tous</option>
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}" @selected(request('supplier_id') == $sup->id)>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="stock" value="Statut stock" />
                    <select id="stock" name="stock" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Tous</option>
                        <option value="in_stock" @selected(request('stock') == 'in_stock')>En stock</option>
                        <option value="low_stock" @selected(request('stock') == 'low_stock')>Stock faible</option>
                        <option value="out_of_stock" @selected(request('stock') == 'out_of_stock')>Rupture</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="sort" value="Trier par" />
                    <select id="sort" name="sort" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="designation" @selected($sortKey === 'designation')>Nom</option>
                        <option value="sale_price" @selected($sortKey === 'sale_price')>Prix de vente</option>
                        <option value="purchase_price" @selected($sortKey === 'purchase_price')>Prix d'achat</option>
                        <option value="stock_quantity" @selected($sortKey === 'stock_quantity')>Quantité</option>
                        <option value="created_at" @selected($sortKey === 'created_at')>Date d'ajout</option>
                    </select>
                </div>
                <div class="md:col-span-6 flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div class="flex items-center gap-4">
                        <select name="dir" class="rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="asc" @selected($direction === 'asc')>Ordre croissant</option>
                            <option value="desc" @selected($direction === 'desc')>Ordre décroissant</option>
                        </select>
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input id="archived" name="archived" type="checkbox" value="1" class="rounded border-gray-300" @checked(request()->boolean('archived')) />
                            Inclure archivés
                        </label>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('products.index') }}" class="text-sm text-gray-600 hover:underline">Réinitialiser</a>
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-[#101d35] rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#172b49]">
                            Filtrer
                        </button>
                    </div>
                </div>
            </form>

            <div x-data="{ selectedIds: [] }" class="space-y-2">
                <div x-show="selectedIds.length > 0" x-cloak
                     class="bg-[#101d35] text-white rounded-lg px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <span><strong x-text="selectedIds.length"></strong> produit(s) sélectionné(s) pour impression d'étiquettes</span>
                    <form method="GET" action="{{ route('products.labels.batch') }}" target="_blank" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="product_ids" :value="selectedIds.join(',')">
                        <select name="count" class="rounded bg-[#172b49] border-white/20 text-white text-xs py-1">
                            <option value="1">1 étiquette / produit</option>
                            <option value="3" selected>3 étiquettes / produit</option>
                            <option value="6">6 étiquettes / produit</option>
                            <option value="12">12 étiquettes / produit</option>
                        </select>
                        <select name="format" class="rounded bg-[#172b49] border-white/20 text-white text-xs py-1">
                            <option value="a4">Planche A4</option>
                            <option value="thermal">Thermique 58mm</option>
                        </select>
                        <button type="submit" class="px-3 py-1.5 rounded bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold uppercase">
                            Imprimer le lot PDF
                        </button>
                    </form>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-3 py-3 w-8">
                                <input type="checkbox"
                                       @change="selectedIds = $event.target.checked ? @js($products->pluck('id')->values()) : []"
                                       class="rounded border-gray-300 text-[#18bd8b] focus:ring-[#18bd8b]" title="Tout sélectionner">
                            </th>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">Réf. / Code-barres</th>
                            <th class="px-4 py-3">Catégorie</th>
                            <th class="px-4 py-3">Fournisseur</th>
                            <th class="px-4 py-3 text-right">Prix d'achat</th>
                            <th class="px-4 py-3 text-right">Prix de vente</th>
                            <th class="px-4 py-3 text-right">Stock</th>
                            <th class="px-4 py-3 text-right">Alerte</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($products as $product)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-3">
                                    <input type="checkbox" :value="{{ $product->id }}" x-model="selectedIds"
                                           class="rounded border-gray-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($product->photo_path)
                                            <img src="{{ app(\App\Services\TenantStorageService::class)->mediaUrl($product->photo_path) }}" alt="{{ $product->designation }}" class="h-10 w-10 rounded object-cover shrink-0" />
                                        @endif
                                        <div>
                                            <a href="{{ route('products.show', $product) }}" class="font-medium text-[#101d35] hover:text-[#18bd8b] hover:underline">
                                                {{ $product->designation }}
                                            </a>
                                            <div class="text-xs text-gray-500">{{ $product->unit }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div>{{ $product->reference ?? '—' }}</div>
                                    <div>{{ $product->barcode ?? '' }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $product->category->name ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $product->supplier->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ number_format($product->purchase_price, 0, ',', ' ') }} FCFA</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-medium">{{ number_format($product->sale_price, 0, ',', ' ') }} FCFA</td>
                                <td class="px-4 py-3 text-right font-semibold {{ $product->stock_quantity <= 0 ? 'text-red-600' : ($product->stock_quantity <= $product->stock_alert ? 'text-amber-600' : 'text-emerald-700') }}">
                                    {{ $product->stock_quantity }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-500">{{ $product->stock_alert }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    @if ($product->trashed())
                                        @can('products.manage')
                                            <form method="POST" action="{{ route('products.restore', $product->id) }}" class="inline" onsubmit="return confirm('Restaurer ce produit ?');">
                                                @csrf
                                                <button type="submit" class="text-emerald-600 hover:underline font-medium">Restaurer</button>
                                            </form>
                                        @endcan
                                    @else
                                        <a href="{{ route('products.show', $product) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                            <x-icon name="eye" class="w-3.5 h-3.5" /><span>Détails</span>
                                        </a>
                                        @can('products.manage')
                                            @php
                                                $editPayload = [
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
                                            <button type="button"
                                                    @click="$dispatch('open-product-edit', @js($editPayload))"
                                                    class="inline-flex items-center gap-1 text-[#F97316] font-semibold hover:underline">
                                                <x-icon name="pencil" class="w-3.5 h-3.5" /><span>Modifier</span>
                                            </button>
                                            <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline" onsubmit="return confirm('Archiver ce produit ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-1 text-[#EF4444] font-semibold hover:underline">
                                                    <x-icon name="trash-2" class="w-3.5 h-3.5" /><span>Archiver</span>
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-gray-500">Aucun produit trouvé.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div>{{ $products->links() }}</div>
        </div>
    </div>

    @can('products.manage')
        @php
            $openProductCreateDrawer = request()->query('open') === 'create'
                || ($errors->any() && old('_drawer') === 'product_create');
            $drawerAdvancedErrorFields = ['stock_quantity', 'stock_alert', 'unit', 'store_id', 'supplier_id', 'barcode_type', 'secondary_unit', 'unit_conversion_rate', 'secondary_unit_price', 'purchase_date', 'expiry_date', 'warranty_months', 'photo'];
            $openDrawerAdvanced = $openProductCreateDrawer
                && collect($drawerAdvancedErrorFields)->contains(fn ($f) => $errors->has($f));
        @endphp

        <x-side-drawer
            name="product-create"
            title="Ajouter un produit"
            subtitle="Remplissez le formulaire pour ajouter un nouveau produit"
            icon="package"
            iconColor="#2563EB"
            maxWidth="w-full md:w-[70vw] lg:w-[44vw] lg:min-w-[540px]"
            :initiallyOpen="$openProductCreateDrawer"
        >
            <form
                method="POST"
                action="{{ route('products.store') }}"
                enctype="multipart/form-data"
                x-data="productCreateFormState({
                    inDrawer: true,
                    brands: @js(($brands ?? collect())->values()->all()),
                    subcategoriesByCategory: @js($subcategoriesByCategory ?? []),
                    initialCategoryId: @js((string) old('category_id', '')),
                    initialSubcategory: @js((string) old('subcategory', '')),
                    initialBrand: @js((string) old('brand', '')),
                    initialPurchasePrice: @js((int) old('purchase_price', 0)),
                    initialSalePrice: @js((int) old('sale_price', 0)),
                    initialPromoPrice: @js(old('promo_price', '')),
                    initialStockQuantity: @js((int) old('stock_quantity', 0)),
                    initialStockAlert: @js((int) old('stock_alert', $defaultAlert ?? 5)),
                    initialUnit: @js((string) old('unit', $units[0] ?? 'pièce')),
                    initialBarcode: @js((string) old('barcode', '')),
                    initialType: @js((string) old('barcode_type', 'AUTO')),
                    initiallyAdvancedOpen: @js($openDrawerAdvanced),
                    lookupUrl: @js(route('api.products.by-barcode')),
                    generateUrl: @js(route('api.products.generate-barcode')),
                    csrfToken: @js(csrf_token()),
                })"
                x-init="init()"
                x-on:prefill-create-barcode.window="prefillBarcode($event.detail)"
                x-on:drawer-closed.window="if ($event.detail === 'product-create') stopCamera()"
                @submit="handleSubmit($event)"
                class="flex-1 flex flex-col min-h-0"
            >
                @csrf
                <input type="hidden" name="_drawer" value="product_create" />

                <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-3.5 bg-white">
                    @include('products._create-form-fields', ['inDrawer' => true])
                </div>

                {{-- Pied de page fixe Annuler / Enregistrer le produit --}}
                <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        @click="$dispatch('close-drawer', 'product-create')"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold transition"
                    >
                        <x-icon name="x" class="w-4 h-4" />
                        <span>Annuler</span>
                    </button>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-show="!submitting" class="inline-flex">
                            <x-icon name="save" class="w-4 h-4" />
                        </span>
                        <span x-text="submitting ? 'Enregistrement...' : 'Enregistrer le produit'"></span>
                    </button>
                </div>
            </form>
        </x-side-drawer>

        @include('products._edit-drawer-form', ['editReturnTo' => 'index'])
    @endcan

    <script>
        function productsIndexScanner(cfg) {
            let webcam = null;
            return {
                cameraOpen: false,
                cameras: [],
                selectedCameraId: '',
                cameraError: '',
                scanMessage: '',
                missingCreateUrl: '',
                missingCreateCode: '',

                init() {
                    if (window.StockProScanner) {
                        window.StockProScanner.attachHidScanner({
                            isEnabled: () => !window.__spDrawerOpen,
                            onScan: (code) => this.handleCode(code),
                        });
                    }
                },

                async toggleCamera() {
                    if (this.cameraOpen) {
                        this.stopCamera();
                        return;
                    }
                    this.cameraOpen = true;
                    this.cameraError = '';
                    await this.$nextTick();
                    await this.startCamera();
                },

                async startCamera() {
                    if (!window.StockProScanner) {
                        this.cameraError = 'Module scanner non chargé.';
                        return;
                    }
                    webcam = webcam || window.StockProScanner.createWebcamScanner();
                    try {
                        await webcam.startSmart(
                            this.$refs.indexVideoEl,
                            this.selectedCameraId,
                            (code) => {
                                this.stopCamera();
                                this.handleCode(code);
                            },
                            (cams, chosenId) => {
                                this.cameras = cams;
                                if (chosenId && !this.selectedCameraId) {
                                    this.selectedCameraId = chosenId;
                                }
                            }
                        );
                    } catch (err) {
                        this.cameraError = webcam.friendlyError(err);
                    }
                },

                async restartCamera() {
                    if (webcam) webcam.stop();
                    this.cameraError = '';
                    await this.startCamera();
                },

                stopCamera() {
                    if (webcam) webcam.stop();
                    this.cameraOpen = false;
                },

                async handleCode(rawCode) {
                    const code = String(rawCode || '').trim();
                    if (!code) return;
                    if (window.StockProScanner) window.StockProScanner.playScanBeep(true);

                    try {
                        const res = await fetch(`${cfg.lookupUrl}?code=${encodeURIComponent(code)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (data.found && data.product?.show_url) {
                                window.location.href = data.product.show_url;
                                return;
                            }
                        }
                    } catch {
                        // fallback to text filter
                    }

                    this.scanMessage = `Aucun produit enregistré avec le code « ${code} ».`;
                    this.missingCreateCode = cfg.canManage ? code : '';
                    this.missingCreateUrl = cfg.canManage
                        ? `${cfg.createUrl}?barcode=${encodeURIComponent(code)}`
                        : '';
                },
            };
        }
    </script>
</x-app-layout>
