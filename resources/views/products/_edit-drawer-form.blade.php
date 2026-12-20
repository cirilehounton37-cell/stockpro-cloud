@php
    $editRouteTemplate = url('/products/__ID__');
    $editErrorsOpen = $errors->any() && old('_drawer') === 'product_edit' && old('_edit_product_id');
    $editErrorProduct = $editErrorsOpen ? \App\Models\Product::find((int) old('_edit_product_id')) : null;

    $editAdvancedFields = ['stock_quantity', 'stock_alert', 'unit', 'store_id', 'supplier_id', 'barcode_type', 'secondary_unit', 'unit_conversion_rate', 'secondary_unit_price', 'purchase_date', 'expiry_date', 'warranty_months', 'photo'];
    $openEditAdvanced = $editErrorsOpen && collect($editAdvancedFields)->contains(fn ($f) => $errors->has($f));
@endphp

<x-side-drawer
    name="product-edit"
    title="Modifier un produit"
    subtitle="Mettez à jour les informations, prix et stock du produit"
    icon="pencil"
    iconColor="#F97316"
    maxWidth="w-full md:w-[70vw] lg:w-[44vw] lg:min-w-[540px]"
    :initiallyOpen="(bool) $editErrorProduct"
>
    <form
        method="POST"
        :action="formAction"
        enctype="multipart/form-data"
        x-data="productEditFormState({
            editRouteTemplate: @js($editRouteTemplate),
            brands: @js(($brands ?? collect())->values()->all()),
            subcategoriesByCategory: @js($subcategoriesByCategory ?? []),
            initialAdvancedOpen: @js($openEditAdvanced),
            reopenPayload: @js($editErrorProduct ? [
                'id'                   => $editErrorProduct->id,
                'designation'          => (string) old('designation', $editErrorProduct->designation),
                'category_id'          => (string) old('category_id', $editErrorProduct->category_id),
                'subcategory'          => (string) old('subcategory', $editErrorProduct->subcategory ?? ''),
                'brand'                => (string) old('brand', $editErrorProduct->brand ?? ''),
                'reference'            => (string) old('reference', $editErrorProduct->reference ?? ''),
                'description'          => (string) old('description', $editErrorProduct->description ?? ''),
                'barcode'              => (string) old('barcode', $editErrorProduct->barcode ?? ''),
                'barcode_type'         => (string) old('barcode_type', $editErrorProduct->barcode_type ?? 'AUTO'),
                'purchase_price'       => (int) old('purchase_price', $editErrorProduct->purchase_price),
                'sale_price'           => (int) old('sale_price', $editErrorProduct->sale_price),
                'promo_price'          => old('promo_price', $editErrorProduct->promo_price),
                'stock_quantity'       => (int) old('stock_quantity', $editErrorProduct->stock_quantity),
                'stock_alert'          => (int) old('stock_alert', $editErrorProduct->stock_alert),
                'unit'                 => (string) old('unit', $editErrorProduct->unit),
                'store_id'             => (string) old('store_id', $editErrorProduct->store_id ?? ''),
                'supplier_id'          => (string) old('supplier_id', $editErrorProduct->supplier_id ?? ''),
                'secondary_unit'       => (string) old('secondary_unit', $editErrorProduct->secondary_unit ?? ''),
                'unit_conversion_rate' => (int) old('unit_conversion_rate', $editErrorProduct->unit_conversion_rate ?? 1),
                'secondary_unit_price' => old('secondary_unit_price', $editErrorProduct->secondary_unit_price),
                'purchase_date'        => (string) old('purchase_date', $editErrorProduct->purchase_date?->format('Y-m-d') ?? ''),
                'expiry_date'          => (string) old('expiry_date', $editErrorProduct->expiry_date?->format('Y-m-d') ?? ''),
                'warranty_months'      => (int) old('warranty_months', $editErrorProduct->warranty_months ?? 0),
                'created_at_formatted' => $editErrorProduct->created_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
                'photo_url'            => $editErrorProduct->photo_path ? app(\App\Services\TenantStorageService::class)->mediaUrl($editErrorProduct->photo_path) : null,
            ] : null),
            lookupUrl: @js(route('api.products.by-barcode')),
            generateUrl: @js(route('api.products.generate-barcode')),
            csrfToken: @js(csrf_token()),
        })"
        x-init="init()"
        x-on:open-product-edit.window="loadProduct($event.detail); $dispatch('open-drawer', 'product-edit')"
        x-on:drawer-closed.window="if ($event.detail === 'product-edit') stopCamera()"
        @submit="handleSubmit($event)"
        class="flex-1 flex flex-col min-h-0"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="_drawer" value="product_edit" />
        <input type="hidden" name="_edit_return_to" value="{{ $editReturnTo ?? 'show' }}" />
        <input type="hidden" name="_edit_product_id" :value="productId" />
        <input type="hidden" name="remove_photo" :value="removePhoto ? 1 : 0" />

        <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-3.5 bg-white">
            @if ($editErrorsOpen)
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <x-icon name="alert-triangle" class="w-4 h-4 text-[#EF4444] shrink-0" />
                        <span>Impossible de mettre à jour le produit :</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 pl-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. Informations générales (Bleu) --}}
            <section class="rounded-xl border border-[#DBEAFE] bg-white overflow-hidden shadow-sm">
                <div class="px-4 py-2.5 bg-[#EFF6FF] border-b border-[#DBEAFE] flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-[#2563EB] text-white inline-flex items-center justify-center shrink-0">
                        <x-icon name="info" class="w-3.5 h-3.5" />
                    </span>
                    <h3 class="text-sm font-bold text-[#1D4ED8]">Informations générales</h3>
                </div>

                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
                    <div>
                        <label for="edit_designation" class="block text-xs font-bold text-slate-800 mb-1">
                            Nom du produit <span class="text-red-500">*</span>
                        </label>
                        <input id="edit_designation" name="designation" type="text" required x-model="designation"
                               class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
                    </div>

                    <div>
                        <label for="edit_category_id" class="block text-xs font-bold text-slate-800 mb-1">
                            Catégorie <span class="text-red-500">*</span>
                        </label>
                        <select id="edit_category_id" name="category_id" required x-model="categoryId" @change="onCategoryChanged()"
                                class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">
                            <option value="">Sélectionner une catégorie</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="edit_subcategory_select" class="block text-xs font-bold text-slate-800">Sous-catégorie</label>
                            <button type="button" x-show="customSubcategoryMode" x-cloak @click="resetSubcategorySelect()"
                                    class="text-[11px] font-semibold text-[#2563EB] hover:underline">← Liste</button>
                        </div>
                        <input type="hidden" name="subcategory" :value="subcategoryValue" />
                        <select x-show="!customSubcategoryMode" id="edit_subcategory_select"
                                x-model="subcategorySelect" @change="onSubcategorySelectChange()"
                                class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">
                            <option value="">Sélectionner une sous-catégorie</option>
                            <template x-for="sub in availableSubcategories" :key="sub">
                                <option :value="sub" x-text="sub"></option>
                            </template>
                            <option value="__new__">+ Autre sous-catégorie...</option>
                        </select>
                        <input x-show="customSubcategoryMode" x-cloak x-ref="customSubInput" type="text"
                               x-model="customSubcategoryText" placeholder="Nouvelle sous-catégorie..."
                               class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="edit_brand_select" class="block text-xs font-bold text-slate-800">Marque</label>
                            <button type="button" x-show="customBrandMode" x-cloak @click="resetBrandSelect()"
                                    class="text-[11px] font-semibold text-[#2563EB] hover:underline">← Liste</button>
                        </div>
                        <input type="hidden" name="brand" :value="brandValue" />
                        <select x-show="!customBrandMode" id="edit_brand_select"
                                x-model="brandSelect" @change="onBrandSelectChange()"
                                class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">
                            <option value="">Sélectionner une marque</option>
                            @foreach ($brands ?? [] as $b)
                                <option value="{{ $b }}">{{ $b }}</option>
                            @endforeach
                            <option value="__new__">+ Autre marque...</option>
                        </select>
                        <input x-show="customBrandMode" x-cloak x-ref="customBrandInput" type="text"
                               x-model="customBrandText" placeholder="Ex: HP, Samsung..."
                               class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
                    </div>

                    <div>
                        <label for="edit_reference" class="block text-xs font-bold text-slate-800 mb-1">Référence</label>
                        <input id="edit_reference" name="reference" type="text" x-model="reference"
                               class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
                    </div>

                    <div>
                        <label for="edit_description" class="block text-xs font-bold text-slate-800 mb-1">Description</label>
                        <textarea id="edit_description" name="description" rows="2" x-model="description"
                                  class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]"></textarea>
                    </div>
                </div>
            </section>

            {{-- 2. Identification et scanner (Violet) --}}
            <section class="rounded-xl border border-[#EDE9FE] bg-white overflow-hidden shadow-sm">
                <div class="px-4 py-2.5 bg-[#F5F3FF] border-b border-[#EDE9FE] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-[#6D28D9] text-white inline-flex items-center justify-center shrink-0">
                            <x-icon name="scan-barcode" class="w-3.5 h-3.5" />
                        </span>
                        <h3 class="text-sm font-bold text-[#5B21B6]">Identification et scanner</h3>
                    </div>
                    <span x-show="scannerNotice" x-cloak x-text="scannerNotice"
                          class="text-[11px] font-semibold text-[#5B21B6] bg-white/90 px-2 py-0.5 rounded border border-[#DDD6FE]"></span>
                </div>

                <div class="p-4 space-y-2.5">
                    <div>
                        <label for="edit_barcode" class="block text-xs font-bold text-slate-800 mb-1">Code-barres</label>
                        <div class="flex gap-2 items-stretch">
                            <input id="edit_barcode" x-ref="barcodeInput" name="barcode" type="text" x-model="barcode"
                                   @change="onBarcodeChanged()" @keydown.enter.prevent="onBarcodeChanged()"
                                   placeholder="Scanner ou saisir le code..."
                                   class="flex-1 min-w-0 rounded-lg border-slate-300 shadow-sm text-sm font-mono py-2 px-3 focus:border-[#6D28D9] focus:ring-[#6D28D9]" />
                            <button type="button" @click="toggleCamera()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold text-white transition shrink-0 shadow-sm"
                                    :class="cameraOpen ? 'bg-[#EF4444] hover:bg-[#DC2626]' : 'bg-[#5B21B6] hover:bg-[#4C1D95]'">
                                <x-icon name="scan-barcode" class="w-4 h-4" />
                                <span x-text="cameraOpen ? 'Arrêter' : 'Scanner'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button type="button" @click="toggleCamera()"
                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition whitespace-nowrap"
                                :class="cameraOpen ? 'bg-[#EF4444] border-[#EF4444] text-white' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100'">
                            <x-icon name="camera" class="w-3.5 h-3.5" />
                            <span>Scanner webcam</span>
                        </button>
                        <button type="button" @click="toggleUsbScanner()"
                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition whitespace-nowrap"
                                :class="usbHidEnabled ? 'bg-[#EFF6FF] border-[#93C5FD] text-[#1D4ED8]' : 'bg-slate-50 border-slate-200 text-slate-600'">
                            <x-icon name="usb" class="w-3.5 h-3.5" />
                            <span>Scanner USB</span>
                        </button>
                        <button type="button" @click="toggleBluetoothScanner()"
                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition whitespace-nowrap"
                                :class="btHidEnabled ? 'bg-[#EFF6FF] border-[#93C5FD] text-[#1D4ED8]' : 'bg-slate-50 border-slate-200 text-slate-600'">
                            <x-icon name="bluetooth" class="w-3.5 h-3.5" />
                            <span>Scanner Bluetooth</span>
                        </button>
                        <button type="button" @click="generateInternalBarcode()" :disabled="generating"
                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition disabled:opacity-50 whitespace-nowrap shadow-sm">
                            <x-icon name="qr-code" class="w-3.5 h-3.5" />
                            <span x-text="generating ? 'Génération...' : 'Générer un code'"></span>
                        </button>
                    </div>

                    <div x-show="existingProduct" x-cloak class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs space-y-1">
                        <div class="font-bold">Attention : ce code-barres appartient déjà à un autre produit !</div>
                        <div>
                            Produit : <strong x-text="existingProduct?.designation"></strong>
                            · Prix : <span x-text="Number(existingProduct?.sale_price || 0).toLocaleString('fr-FR')"></span> FCFA
                        </div>
                    </div>

                    <div x-show="cameraOpen" x-cloak class="bg-[#14213D] text-white rounded-xl p-3 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-[#10B981]">Caméra en direct</span>
                            <button type="button" @click="stopCamera()" class="px-2 py-1 rounded bg-[#EF4444] text-xs font-semibold">Arrêter</button>
                        </div>
                        <div x-show="cameraError" class="p-2 rounded bg-red-500/20 text-red-100 text-xs" x-text="cameraError"></div>
                        <div class="relative max-w-sm mx-auto rounded-lg overflow-hidden bg-black aspect-video">
                            <video x-ref="videoEl" class="w-full h-full object-cover" autoplay muted playsinline></video>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Prix et commercialisation (Vert clair) --}}
            <section class="rounded-xl border border-[#D1FAE5] bg-white overflow-hidden shadow-sm">
                <div class="px-4 py-2.5 bg-[#ECFDF5] border-b border-[#D1FAE5] flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-[#10B981] text-white inline-flex items-center justify-center shrink-0">
                        <x-icon name="dollar-sign" class="w-3.5 h-3.5" />
                    </span>
                    <h3 class="text-sm font-bold text-[#047857]">Prix et commercialisation</h3>
                </div>

                <div class="p-4 space-y-2.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="edit_purchase_price" class="block text-xs font-bold text-slate-800 mb-1">
                                Prix d'achat <span class="text-red-500">*</span>
                            </label>
                            <div class="relative flex items-center rounded-lg border border-slate-300 bg-white focus-within:border-[#10B981] focus-within:ring-1 focus-within:ring-[#10B981]">
                                <input id="edit_purchase_price" name="purchase_price" type="number" min="0" required
                                       x-model.number="purchasePrice" class="w-full border-0 bg-transparent text-sm py-2 pl-3 pr-12 focus:ring-0" />
                                <span class="pr-2.5 text-[11px] font-bold text-slate-500 pointer-events-none shrink-0">FCFA</span>
                            </div>
                        </div>
                        <div>
                            <label for="edit_sale_price" class="block text-xs font-bold text-slate-800 mb-1">
                                Prix de vente <span class="text-red-500">*</span>
                            </label>
                            <div class="relative flex items-center rounded-lg border border-slate-300 bg-white focus-within:border-[#10B981] focus-within:ring-1 focus-within:ring-[#10B981]">
                                <input id="edit_sale_price" name="sale_price" type="number" min="0" required
                                       x-model.number="salePrice" class="w-full border-0 bg-transparent text-sm py-2 pl-3 pr-12 focus:ring-0" />
                                <span class="pr-2.5 text-[11px] font-bold text-slate-500 pointer-events-none shrink-0">FCFA</span>
                            </div>
                        </div>
                        <div>
                            <label for="edit_promo_price" class="block text-xs font-bold text-slate-800 mb-1">Prix promotionnel</label>
                            <div class="relative flex items-center rounded-lg border border-slate-300 bg-white focus-within:border-[#10B981] focus-within:ring-1 focus-within:ring-[#10B981]">
                                <input id="edit_promo_price" name="promo_price" type="number" min="0"
                                       x-model="promoPrice" class="w-full border-0 bg-transparent text-sm py-2 pl-3 pr-12 focus:ring-0" />
                                <span class="pr-2.5 text-[11px] font-bold text-slate-500 pointer-events-none shrink-0">FCFA</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-0.5">
                        <div class="rounded-lg px-3 py-1.5 text-xs font-bold"
                             :class="marginFcfa >= 0 ? 'bg-[#D1FAE5]/70 text-[#065F46]' : 'bg-red-50 text-red-700'">
                            Marge : <span x-text="marginFcfa.toLocaleString('fr-FR')"></span> FCFA
                        </div>
                        <div class="rounded-lg px-3 py-1.5 text-xs font-bold"
                             :class="marginRate >= 0 ? 'bg-[#E0F2FE] text-[#0369A1]' : 'bg-red-50 text-red-700'">
                            Taux de marge : <span x-text="marginRate.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 1 }) + '%'"></span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 4. Accordéon Options complémentaires --}}
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                <button type="button" @click="advancedOpen = !advancedOpen"
                        class="w-full px-4 py-2.5 flex items-center justify-between text-left bg-slate-50/70 hover:bg-slate-100/70 transition">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                        <x-icon name="warehouse" class="w-4 h-4 text-[#06B6D4]" />
                        <span>Options complémentaires (stock, format, dates, photo)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] text-slate-500 font-medium hidden sm:inline">
                            Stock: <span x-text="stockQty"></span> <span x-text="unitValue"></span> · Seuil: <span x-text="stockAlert"></span>
                        </span>
                        <span class="inline-flex transition-transform duration-200" :class="advancedOpen ? 'rotate-180' : ''">
                            <x-icon name="chevron-down" class="w-4 h-4 text-slate-500" />
                        </span>
                    </div>
                </button>

                <div x-show="advancedOpen" x-cloak class="p-4 border-t border-slate-200 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="edit_stock_quantity" value="Quantité disponible *" />
                            <input id="edit_stock_quantity" name="stock_quantity" type="number" min="0" required x-model.number="stockQty"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm" />
                        </div>
                        <div>
                            <x-input-label for="edit_stock_alert" value="Stock minimum (alerte) *" />
                            <input id="edit_stock_alert" name="stock_alert" type="number" min="0" required x-model.number="stockAlert"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm" />
                        </div>
                        <div>
                            <x-input-label for="edit_unit" value="Unité de mesure *" />
                            <input id="edit_unit" name="unit" type="text" list="edit_units_list" required x-model="unitValue"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm" />
                            <datalist id="edit_units_list">
                                @foreach ($units as $u)
                                    <option value="{{ $u }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <x-input-label for="edit_store_id" value="Magasin / Emplacement" />
                            <select id="edit_store_id" name="store_id" x-model="storeId"
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm">
                                <option value="">-- Stock général / Principal --</option>
                                @foreach ($stores ?? [] as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}{{ $st->is_default ? ' (Principal)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="edit_supplier_id" value="Fournisseur principal" />
                            <select id="edit_supplier_id" name="supplier_id" x-model="supplierId"
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm">
                                <option value="">-- Aucun --</option>
                                @foreach ($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="edit_barcode_type" value="Format du code-barres" />
                            <select id="edit_barcode_type" name="barcode_type" x-model="barcodeType"
                                    class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm">
                                @foreach ($barcodeFormats as $fmtCode => $fmtLabel)
                                    <option value="{{ $fmtCode }}">{{ $fmtLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <x-input-label for="edit_secondary_unit" value="Unité gros (optionnel)" />
                            <input id="edit_secondary_unit" name="secondary_unit" type="text" x-model="secondaryUnit"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-xs" />
                        </div>
                        <div>
                            <x-input-label for="edit_unit_conversion_rate" value="1 gros = X unités" />
                            <input id="edit_unit_conversion_rate" name="unit_conversion_rate" type="number" min="1" x-model.number="unitConversionRate"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-xs" />
                        </div>
                        <div>
                            <x-input-label for="edit_secondary_unit_price" value="Prix gros (FCFA)" />
                            <input id="edit_secondary_unit_price" name="secondary_unit_price" type="number" min="0" x-model="secondaryUnitPrice"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-xs" />
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="edit_purchase_date" value="Date d'achat / réception" />
                            <input id="edit_purchase_date" name="purchase_date" type="date" x-model="purchaseDate"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm" />
                        </div>
                        <div>
                            <x-input-label value="Date d'enregistrement" />
                            <div class="mt-1 h-[38px] px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 flex items-center justify-between">
                                <span class="font-semibold" x-text="createdAtFormatted || '—'"></span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 text-[10px] font-bold">Enregistrée</span>
                            </div>
                        </div>
                        <div>
                            <x-input-label for="edit_expiry_date" value="Date de péremption (facultative)" />
                            <input id="edit_expiry_date" name="expiry_date" type="date" x-model="expiryDate"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm" />
                        </div>
                        <div>
                            <x-input-label for="edit_warranty_months" value="Garantie (mois, facultative)" />
                            <input id="edit_warranty_months" name="warranty_months" type="number" min="0" max="120" x-model.number="warrantyMonths"
                                   class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm" />
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-4">
                        <div class="w-16 h-16 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="photoPreviewUrl">
                                <img :src="photoPreviewUrl" alt="Aperçu produit" class="w-full h-full object-cover" />
                            </template>
                            <template x-if="!photoPreviewUrl">
                                <x-icon name="camera" class="w-6 h-6 text-slate-400" />
                            </template>
                        </div>
                        <div class="flex-1 min-w-[180px] space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <label for="edit_photo_input"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#14213D] hover:bg-[#1E293B] text-white text-xs font-semibold cursor-pointer transition">
                                    <x-icon name="upload" class="w-3.5 h-3.5" />
                                    <span x-text="photoPreviewUrl ? 'Remplacer la photo' : 'Importer une photo'"></span>
                                </label>
                                <button type="button" x-show="photoPreviewUrl" x-cloak @click="clearPhoto()"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition">
                                    <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                    <span>Supprimer</span>
                                </button>
                            </div>
                            <input id="edit_photo_input" x-ref="photoInput" name="photo" type="file"
                                   accept="image/jpeg,image/png,image/webp" @change="onPhotoSelected($event)" class="sr-only" />
                            <p class="text-[11px] text-slate-500">JPEG, PNG ou WebP (max 2 Mo).</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 gap-3">
            <button type="button" @click="$dispatch('close-drawer', 'product-edit')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold transition">
                <x-icon name="x" class="w-4 h-4" />
                <span>Annuler</span>
            </button>
            <button type="submit" :disabled="submitting"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60">
                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-show="!submitting" class="inline-flex"><x-icon name="save" class="w-4 h-4" /></span>
                <span x-text="submitting ? 'Mise à jour...' : 'Mettre à jour'"></span>
            </button>
        </div>
    </form>
</x-side-drawer>

@once
    <script>
        function productEditFormState(cfg) {
            let webcam = null;
            const existingBrands = Array.isArray(cfg.brands) ? cfg.brands : [];
            const subcategoriesMap = cfg.subcategoriesByCategory || {};

            return {
                productId: '',
                formAction: '',
                designation: '',
                categoryId: '',
                subcategorySelect: '',
                customSubcategoryMode: false,
                customSubcategoryText: '',
                brandSelect: '',
                customBrandMode: false,
                customBrandText: '',
                reference: '',
                description: '',
                barcode: '',
                barcodeType: 'AUTO',
                purchasePrice: 0,
                salePrice: 0,
                promoPrice: '',
                stockQty: 0,
                stockAlert: 5,
                unitValue: 'pièce',
                storeId: '',
                supplierId: '',
                secondaryUnit: '',
                unitConversionRate: 1,
                secondaryUnitPrice: '',
                purchaseDate: '',
                expiryDate: '',
                warrantyMonths: 0,
                createdAtFormatted: '',
                photoPreviewUrl: null,
                removePhoto: false,
                usbHidEnabled: true,
                btHidEnabled: true,
                scannerNotice: '',
                cameraOpen: false,
                cameras: [],
                selectedCameraId: '',
                cameraError: '',
                existingProduct: null,
                generating: false,
                advancedOpen: Boolean(cfg.initiallyAdvancedOpen),
                submitting: false,

                init() {
                    if (cfg.reopenPayload) {
                        this.loadProduct(cfg.reopenPayload);
                    }
                    if (window.StockProScanner) {
                        window.StockProScanner.attachHidScanner({
                            isEnabled: () => (this.usbHidEnabled || this.btHidEnabled) && Boolean(this.productId) && Boolean(window.__spDrawerOpen),
                            onScan: (code) => this.applyScannedCode(code),
                        });
                    }
                },

                loadProduct(p) {
                    if (!p) return;
                    this.productId = p.id || '';
                    this.formAction = String(cfg.editRouteTemplate || '').replace('__ID__', String(this.productId));
                    this.designation = p.designation || '';
                    this.categoryId = p.category_id ? String(p.category_id) : '';

                    const sub = String(p.subcategory || '');
                    const catSubs = this.categoryId && Array.isArray(subcategoriesMap[this.categoryId]) ? subcategoriesMap[this.categoryId] : [];
                    if (sub && !catSubs.includes(sub)) {
                        this.customSubcategoryMode = true;
                        this.customSubcategoryText = sub;
                        this.subcategorySelect = '__new__';
                    } else {
                        this.customSubcategoryMode = false;
                        this.customSubcategoryText = '';
                        this.subcategorySelect = sub;
                    }

                    const br = String(p.brand || '');
                    if (br && !existingBrands.includes(br)) {
                        this.customBrandMode = true;
                        this.customBrandText = br;
                        this.brandSelect = '__new__';
                    } else {
                        this.customBrandMode = false;
                        this.customBrandText = '';
                        this.brandSelect = br;
                    }

                    this.reference = p.reference || '';
                    this.description = p.description || '';
                    this.barcode = p.barcode || '';
                    this.barcodeType = p.barcode_type || 'AUTO';
                    this.purchasePrice = Number(p.purchase_price ?? 0) || 0;
                    this.salePrice = Number(p.sale_price ?? 0) || 0;
                    this.promoPrice = p.promo_price !== null && p.promo_price !== undefined ? p.promo_price : '';
                    this.stockQty = Number(p.stock_quantity ?? 0) || 0;
                    this.stockAlert = Number(p.stock_alert ?? 5) || 0;
                    this.unitValue = p.unit || 'pièce';
                    this.storeId = p.store_id ? String(p.store_id) : '';
                    this.supplierId = p.supplier_id ? String(p.supplier_id) : '';
                    this.secondaryUnit = p.secondary_unit || '';
                    this.unitConversionRate = Number(p.unit_conversion_rate ?? 1) || 1;
                    this.secondaryUnitPrice = p.secondary_unit_price !== null && p.secondary_unit_price !== undefined ? p.secondary_unit_price : '';
                    this.purchaseDate = p.purchase_date || '';
                    this.expiryDate = p.expiry_date || '';
                    this.warrantyMonths = Number(p.warranty_months ?? 0) || 0;
                    this.createdAtFormatted = p.created_at_formatted || '';
                    this.photoPreviewUrl = p.photo_url || null;
                    this.removePhoto = false;
                    this.existingProduct = null;
                    this.scannerNotice = '';
                    if (this.$refs.photoInput) this.$refs.photoInput.value = '';
                },

                get availableSubcategories() {
                    if (!this.categoryId) return [];
                    return Array.isArray(subcategoriesMap[String(this.categoryId)]) ? subcategoriesMap[String(this.categoryId)] : [];
                },
                get subcategoryValue() {
                    return this.customSubcategoryMode ? String(this.customSubcategoryText || '').trim() : String(this.subcategorySelect || '');
                },
                get brandValue() {
                    return this.customBrandMode ? String(this.customBrandText || '').trim() : String(this.brandSelect || '');
                },
                onCategoryChanged() {
                    if (!this.customSubcategoryMode && !this.availableSubcategories.includes(this.subcategorySelect)) {
                        this.subcategorySelect = '';
                    }
                },
                onSubcategorySelectChange() {
                    if (this.subcategorySelect === '__new__') {
                        this.customSubcategoryMode = true;
                        this.$nextTick(() => this.$refs.customSubInput?.focus());
                    }
                },
                resetSubcategorySelect() { this.customSubcategoryMode = false; this.customSubcategoryText = ''; this.subcategorySelect = ''; },
                onBrandSelectChange() {
                    if (this.brandSelect === '__new__') {
                        this.customBrandMode = true;
                        this.$nextTick(() => this.$refs.customBrandInput?.focus());
                    }
                },
                resetBrandSelect() { this.customBrandMode = false; this.customBrandText = ''; this.brandSelect = ''; },

                get marginFcfa() { return (Number(this.salePrice) || 0) - (Number(this.purchasePrice) || 0); },
                get marginRate() {
                    const s = Number(this.salePrice) || 0;
                    return s > 0 ? Math.round((this.marginFcfa / s) * 1000) / 10 : 0;
                },

                toggleUsbScanner() {
                    this.usbHidEnabled = !this.usbHidEnabled;
                    this.scannerNotice = this.usbHidEnabled ? 'Lecteur USB prêt' : 'Lecteur USB désactivé';
                    if (this.usbHidEnabled) this.$nextTick(() => this.$refs.barcodeInput?.focus());
                },
                toggleBluetoothScanner() {
                    this.btHidEnabled = !this.btHidEnabled;
                    this.scannerNotice = this.btHidEnabled ? 'Lecteur Bluetooth prêt' : 'Lecteur Bluetooth désactivé';
                    if (this.btHidEnabled) this.$nextTick(() => this.$refs.barcodeInput?.focus());
                },
                applyScannedCode(code) {
                    this.barcode = String(code || '').trim();
                    if (window.StockProScanner) {
                        this.barcodeType = window.StockProScanner.detectBarcodeFormat(this.barcode);
                        window.StockProScanner.playScanBeep(true);
                    }
                    this.checkDuplicate();
                },
                onBarcodeChanged() { this.checkDuplicate(); },
                async checkDuplicate() {
                    const clean = String(this.barcode || '').trim();
                    if (!clean) { this.existingProduct = null; return; }
                    try {
                        const res = await fetch(`${cfg.lookupUrl}?code=${encodeURIComponent(clean)}`, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.existingProduct = (data.found && Number(data.product?.id) !== Number(this.productId)) ? data.product : null;
                    } catch { this.existingProduct = null; }
                },
                async generateInternalBarcode() {
                    this.generating = true;
                    try {
                        const res = await fetch(cfg.generateUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.barcode) {
                            this.barcode = data.barcode;
                            this.barcodeType = data.barcode_type || 'EAN13';
                            this.existingProduct = null;
                            this.scannerNotice = 'Code-barres interne généré';
                        }
                    } finally { this.generating = false; }
                },
                async toggleCamera() {
                    if (this.cameraOpen) { this.stopCamera(); return; }
                    this.cameraOpen = true;
                    this.cameraError = '';
                    await this.$nextTick();
                    if (!window.StockProScanner) { this.cameraError = 'Module scanner non chargé.'; return; }
                    webcam = webcam || window.StockProScanner.createWebcamScanner();
                    try {
                        await webcam.startSmart(this.$refs.videoEl, this.selectedCameraId, (code) => { this.applyScannedCode(code); this.stopCamera(); }, () => {});
                    } catch (err) { this.cameraError = webcam.friendlyError(err); }
                },
                stopCamera() { if (webcam) webcam.stop(); this.cameraOpen = false; },
                onPhotoSelected(e) {
                    const file = e.target?.files?.[0];
                    if (file) {
                        this.photoPreviewUrl = URL.createObjectURL(file);
                        this.removePhoto = false;
                    }
                },
                clearPhoto() {
                    this.photoPreviewUrl = null;
                    this.removePhoto = true;
                    if (this.$refs.photoInput) this.$refs.photoInput.value = '';
                },
                handleSubmit(e) {
                    if (this.submitting) { e.preventDefault(); return; }
                    this.submitting = true;
                },
            };
        }
    </script>
@endonce
