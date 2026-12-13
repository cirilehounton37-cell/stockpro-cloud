@php
    $inDrawer = (bool) ($inDrawer ?? false);
    $idPrefix = $inDrawer ? 'drawer_create_' : 'page_create_';
    $initialBarcode = (string) old('barcode', $inDrawer ? '' : request('barcode', ''));
    $initialBarcodeType = (string) old('barcode_type', 'AUTO');
    $initialCategoryId = (string) old('category_id', '');
    $initialSubcategory = (string) old('subcategory', '');
    $initialBrand = (string) old('brand', '');
    $initialUnit = (string) old('unit', $units[0] ?? 'pièce');
    $initialSecondaryUnit = (string) old('secondary_unit', '');
    $initialRate = (int) old('unit_conversion_rate', 1);
    $defaultStoreId = $stores->firstWhere('is_default', true)?->id ?? $stores->first()?->id;

    $hasFormErrors = $errors->any() && (! $inDrawer || old('_drawer') === 'product_create');
    $advancedErrorFields = ['stock_quantity', 'stock_alert', 'unit', 'store_id', 'supplier_id', 'barcode_type', 'secondary_unit', 'unit_conversion_rate', 'secondary_unit_price', 'purchase_date', 'expiry_date', 'warranty_months', 'photo'];
    $hasAdvancedErrors = $hasFormErrors && collect($advancedErrorFields)->contains(fn ($f) => $errors->has($f));
@endphp

@if ($hasFormErrors)
    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
        <div class="font-bold flex items-center gap-1.5">
            <x-icon name="alert-triangle" class="w-4 h-4 text-[#EF4444] shrink-0" />
            <span>Impossible d'enregistrer le produit. Vérifiez les champs ci-dessous :</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5 pl-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- 1. Carte Informations générales (Thème Bleu) --}}
<section class="rounded-xl border border-[#DBEAFE] bg-white overflow-hidden shadow-sm">
    <div class="px-4 py-2.5 bg-[#EFF6FF] border-b border-[#DBEAFE] flex items-center gap-2.5">
        <span class="w-6 h-6 rounded-full bg-[#2563EB] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="info" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#1D4ED8]">Informations générales</h3>
    </div>

    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
        {{-- Ligne 1 : Nom du produit | Catégorie --}}
        <div>
            <label for="{{ $idPrefix }}designation" class="block text-xs font-bold text-slate-800 mb-1">
                Nom du produit <span class="text-red-500">*</span>
            </label>
            <input id="{{ $idPrefix }}designation" name="designation" type="text" required
                   value="{{ old('designation') }}"
                   placeholder="Ex. Ordinateur HP"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('designation')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}category_id" class="block text-xs font-bold text-slate-800 mb-1">
                Catégorie <span class="text-red-500">*</span>
            </label>
            <select id="{{ $idPrefix }}category_id" name="category_id" required x-model="categoryId"
                    @change="onCategoryChanged()"
                    class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">
                <option value="">Sélectionner une catégorie</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
        </div>

        {{-- Ligne 2 : Sous-catégorie (dépendante de Catégorie) | Marque (liste déroulante existante) --}}
        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="{{ $idPrefix }}subcategory_select" class="block text-xs font-bold text-slate-800">
                    Sous-catégorie
                </label>
                <button type="button" x-show="customSubcategoryMode" x-cloak @click="resetSubcategorySelect()"
                        class="text-[11px] font-semibold text-[#2563EB] hover:underline">
                    ← Liste
                </button>
            </div>
            <input type="hidden" name="subcategory" :value="subcategoryValue" />
            <select x-show="!customSubcategoryMode" id="{{ $idPrefix }}subcategory_select"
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
            <x-input-error :messages="$errors->get('subcategory')" class="mt-1" />
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="{{ $idPrefix }}brand_select" class="block text-xs font-bold text-slate-800">
                    Marque
                </label>
                <button type="button" x-show="customBrandMode" x-cloak @click="resetBrandSelect()"
                        class="text-[11px] font-semibold text-[#2563EB] hover:underline">
                    ← Liste
                </button>
            </div>
            <input type="hidden" name="brand" :value="brandValue" />
            <select x-show="!customBrandMode" id="{{ $idPrefix }}brand_select"
                    x-model="brandSelect" @change="onBrandSelectChange()"
                    class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">
                <option value="">Sélectionner une marque</option>
                @foreach ($brands ?? [] as $b)
                    <option value="{{ $b }}">{{ $b }}</option>
                @endforeach
                <option value="__new__">+ Autre marque...</option>
            </select>
            <input x-show="customBrandMode" x-cloak x-ref="customBrandInput" type="text"
                   x-model="customBrandText" placeholder="Ex: HP, Samsung, Nestlé..."
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('brand')" class="mt-1" />
        </div>

        {{-- Ligne 3 : Référence | Description --}}
        <div>
            <label for="{{ $idPrefix }}reference" class="block text-xs font-bold text-slate-800 mb-1">
                Référence
            </label>
            <input id="{{ $idPrefix }}reference" name="reference" type="text"
                   value="{{ old('reference') }}"
                   placeholder="Ex. PC001"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('reference')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}description" class="block text-xs font-bold text-slate-800 mb-1">
                Description
            </label>
            <textarea id="{{ $idPrefix }}description" name="description" rows="2"
                      placeholder="Description du produit..."
                      class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('description') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </div>
    </div>
</section>

{{-- 2. Carte Identification et scanner (Thème Violet) --}}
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
            <label for="{{ $idPrefix }}barcode" class="block text-xs font-bold text-slate-800 mb-1">
                Code-barres
            </label>
            <div class="flex gap-2 items-stretch">
                <input id="{{ $idPrefix }}barcode" x-ref="barcodeInput" name="barcode" type="text" x-model="barcode"
                       @change="onBarcodeChanged()" @keydown.enter.prevent="onBarcodeChanged()"
                       placeholder="Scanner ou saisir le code..."
                       class="flex-1 min-w-0 rounded-lg border-slate-300 shadow-sm text-sm font-mono py-2 px-3 focus:border-[#6D28D9] focus:ring-[#6D28D9]" />
                <button type="button" @click="toggleCamera()"
                        aria-label="Scanner avec la caméra"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold text-white transition shrink-0 shadow-sm"
                        :class="cameraOpen ? 'bg-[#EF4444] hover:bg-[#DC2626]' : 'bg-[#5B21B6] hover:bg-[#4C1D95]'">
                    <x-icon name="scan-barcode" class="w-4 h-4" />
                    <span x-text="cameraOpen ? 'Arrêter' : 'Scanner'"></span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('barcode')" class="mt-1" />
        </div>

        {{-- Barre d'actions scanner : Webcam, USB, Bluetooth, Générer un code --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <button type="button" @click="toggleCamera()"
                    aria-label="Scanner avec la caméra"
                    class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition whitespace-nowrap"
                    :class="cameraOpen ? 'bg-[#EF4444] border-[#EF4444] text-white' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100'">
                <x-icon name="camera" class="w-3.5 h-3.5" />
                <span>Scanner webcam</span>
            </button>

            <button type="button" @click="toggleUsbScanner()"
                    aria-label="Lecteur USB / Bluetooth actif"
                    class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition whitespace-nowrap"
                    :class="usbHidEnabled ? 'bg-[#EFF6FF] border-[#93C5FD] text-[#1D4ED8]' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'">
                <x-icon name="usb" class="w-3.5 h-3.5" />
                <span>Scanner USB</span>
            </button>

            <button type="button" @click="toggleBluetoothScanner()"
                    class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition whitespace-nowrap"
                    :class="btHidEnabled ? 'bg-[#EFF6FF] border-[#93C5FD] text-[#1D4ED8]' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'">
                <x-icon name="bluetooth" class="w-3.5 h-3.5" />
                <span>Scanner Bluetooth</span>
            </button>

            <button type="button" @click="generateInternalBarcode()" :disabled="generating"
                    aria-label="Générer code interne"
                    class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition disabled:opacity-50 whitespace-nowrap shadow-sm">
                <x-icon name="qr-code" class="w-3.5 h-3.5" />
                <span x-text="generating ? 'Génération...' : 'Générer un code'"></span>
            </button>
        </div>

        {{-- Alerte si doublon détecté --}}
        <div x-show="existingProduct" x-cloak class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs space-y-1">
            <div class="font-bold">Attention : ce code-barres existe déjà dans votre catalogue !</div>
            <div>
                Produit : <strong x-text="existingProduct?.designation"></strong>
                <span x-show="existingProduct?.reference"> · Réf : <span x-text="existingProduct?.reference"></span></span>
                · Prix : <span x-text="Number(existingProduct?.sale_price || 0).toLocaleString('fr-FR')"></span> FCFA
                · Stock : <span x-text="existingProduct?.stock_quantity"></span>
            </div>
            <div class="flex gap-3 pt-1">
                <a :href="existingProduct?.show_url" class="font-bold text-[#14213D] underline">Voir la fiche</a>
                <a :href="existingProduct?.edit_url" class="font-bold text-emerald-700 underline">Modifier ce produit</a>
            </div>
        </div>

        {{-- Zone caméra en direct --}}
        <div x-show="cameraOpen" x-cloak class="bg-[#14213D] text-white rounded-xl p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-semibold text-[#10B981]">Caméra en direct — placez le code-barres devant l'objectif</div>
                <div class="flex items-center gap-2">
                    <select x-show="cameras.length > 1" x-model="selectedCameraId" @change="restartCamera()"
                            class="rounded-lg bg-[#1E293B] border border-white/20 text-white text-xs py-1 px-2">
                        <template x-for="cam in cameras" :key="cam.deviceId">
                            <option :value="cam.deviceId" x-text="cam.label"></option>
                        </template>
                    </select>
                    <button type="button" @click="restartCamera()" class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-xs font-semibold">
                        Redémarrer
                    </button>
                    <button type="button" @click="stopCamera()" class="px-2 py-1 rounded bg-[#EF4444] hover:bg-[#DC2626] text-xs font-semibold">
                        Arrêter
                    </button>
                </div>
            </div>
            <div x-show="cameraError" class="p-2.5 rounded-lg bg-red-500/20 border border-red-400 text-red-100 text-xs" x-text="cameraError"></div>
            <div class="relative max-w-sm mx-auto rounded-lg overflow-hidden bg-black aspect-video flex items-center justify-center">
                <video x-ref="videoEl" class="w-full h-full object-cover" autoplay muted playsinline></video>
            </div>
        </div>
    </div>
</section>

{{-- 3. Carte Prix et commercialisation (Thème Vert clair) --}}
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
                <label for="{{ $idPrefix }}purchase_price" class="block text-xs font-bold text-slate-800 mb-1">
                    Prix d'achat <span class="text-red-500">*</span>
                </label>
                <div class="relative flex items-center rounded-lg border border-slate-300 shadow-sm bg-white focus-within:border-[#10B981] focus-within:ring-1 focus-within:ring-[#10B981]">
                    <input id="{{ $idPrefix }}purchase_price" name="purchase_price" type="number" min="0" required
                           x-model.number="purchasePrice" placeholder="0"
                           class="w-full border-0 bg-transparent text-sm py-2 pl-3 pr-12 focus:ring-0" />
                    <span class="pr-2.5 text-[11px] font-bold text-slate-500 pointer-events-none shrink-0">FCFA</span>
                </div>
                <x-input-error :messages="$errors->get('purchase_price')" class="mt-1" />
            </div>

            <div>
                <label for="{{ $idPrefix }}sale_price" class="block text-xs font-bold text-slate-800 mb-1">
                    Prix de vente <span class="text-red-500">*</span>
                </label>
                <div class="relative flex items-center rounded-lg border border-slate-300 shadow-sm bg-white focus-within:border-[#10B981] focus-within:ring-1 focus-within:ring-[#10B981]">
                    <input id="{{ $idPrefix }}sale_price" name="sale_price" type="number" min="0" required
                           x-model.number="salePrice" placeholder="0"
                           class="w-full border-0 bg-transparent text-sm py-2 pl-3 pr-12 focus:ring-0" />
                    <span class="pr-2.5 text-[11px] font-bold text-slate-500 pointer-events-none shrink-0">FCFA</span>
                </div>
                <x-input-error :messages="$errors->get('sale_price')" class="mt-1" />
            </div>

            <div>
                <label for="{{ $idPrefix }}promo_price" class="block text-xs font-bold text-slate-800 mb-1">
                    Prix promotionnel
                </label>
                <div class="relative flex items-center rounded-lg border border-slate-300 shadow-sm bg-white focus-within:border-[#10B981] focus-within:ring-1 focus-within:ring-[#10B981]">
                    <input id="{{ $idPrefix }}promo_price" name="promo_price" type="number" min="0"
                           x-model="promoPrice" placeholder="0"
                           class="w-full border-0 bg-transparent text-sm py-2 pl-3 pr-12 focus:ring-0" />
                    <span class="pr-2.5 text-[11px] font-bold text-slate-500 pointer-events-none shrink-0">FCFA</span>
                </div>
                <x-input-error :messages="$errors->get('promo_price')" class="mt-1" />
            </div>
        </div>

        {{-- Calculs automatiques Marge & Taux de marge --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-0.5">
            <div class="rounded-lg px-3 py-1.5 text-xs font-bold flex items-center justify-between"
                 :class="marginFcfa >= 0 ? 'bg-[#D1FAE5]/70 text-[#065F46]' : 'bg-red-50 text-red-700 border border-red-200'">
                <span>Marge : <span x-text="marginFcfa.toLocaleString('fr-FR')"></span> FCFA</span>
            </div>

            <div class="rounded-lg px-3 py-1.5 text-xs font-bold flex items-center justify-between"
                 :class="marginRate >= 0 ? 'bg-[#E0F2FE] text-[#0369A1]' : 'bg-red-50 text-red-700 border border-red-200'">
                <span>Taux de marge : <span x-text="marginRate.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 1 }) + '%'"></span></span>
            </div>
        </div>
    </div>
</section>

{{-- 4. Accordéon discret (replié par défaut) : Stock, unités, fournisseur, dates et photo --}}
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
        {{-- Stock & Unité & Magasin --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <x-input-label :for="$idPrefix.'stock_quantity'" value="Quantité initiale *" />
                <input id="{{ $idPrefix }}stock_quantity" name="stock_quantity" type="number" min="0" required
                       x-model.number="stockQty"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
                <x-input-error :messages="$errors->get('stock_quantity')" class="mt-1" />
            </div>

            <div>
                <x-input-label :for="$idPrefix.'stock_alert'" value="Stock minimum (alerte) *" />
                <input id="{{ $idPrefix }}stock_alert" name="stock_alert" type="number" min="0" required
                       x-model.number="stockAlert"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
                <x-input-error :messages="$errors->get('stock_alert')" class="mt-1" />
            </div>

            <div>
                <x-input-label :for="$idPrefix.'unit'" value="Unité de mesure *" />
                <input id="{{ $idPrefix }}unit" name="unit" type="text" list="{{ $idPrefix }}units_list" required
                       x-model="unitValue"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
                <datalist id="{{ $idPrefix }}units_list">
                    @foreach ($units as $u)
                        <option value="{{ $u }}">
                    @endforeach
                </datalist>
                <x-input-error :messages="$errors->get('unit')" class="mt-1" />
            </div>

            <div>
                <x-input-label :for="$idPrefix.'store_id'" value="Magasin / Emplacement" />
                <select id="{{ $idPrefix }}store_id" name="store_id"
                        class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#06B6D4] focus:ring-[#06B6D4]">
                    <option value="">-- Stock général / Principal --</option>
                    @foreach ($stores ?? [] as $st)
                        <option value="{{ $st->id }}" @selected(old('store_id', $defaultStoreId) == $st->id)>
                            {{ $st->name }}{{ $st->is_default ? ' (Principal)' : '' }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('store_id')" class="mt-1" />
            </div>

            <div>
                <x-input-label :for="$idPrefix.'supplier_id'" value="Fournisseur principal" />
                <select id="{{ $idPrefix }}supplier_id" name="supplier_id"
                        class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#06B6D4] focus:ring-[#06B6D4]">
                    <option value="">-- Aucun --</option>
                    @foreach ($suppliers as $sup)
                        <option value="{{ $sup->id }}" @selected(old('supplier_id') == $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('supplier_id')" class="mt-1" />
            </div>

            <div>
                <x-input-label :for="$idPrefix.'barcode_type'" value="Format du code-barres" />
                <select id="{{ $idPrefix }}barcode_type" name="barcode_type" x-model="barcodeType"
                        class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#8B5CF6] focus:ring-[#8B5CF6]">
                    @foreach ($barcodeFormats as $fmtCode => $fmtLabel)
                        <option value="{{ $fmtCode }}">{{ $fmtLabel }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('barcode_type')" class="mt-1" />
            </div>
        </div>

        {{-- Unité gros / conversion --}}
        <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <x-input-label :for="$idPrefix.'secondary_unit'" value="Unité gros (optionnel)" />
                <input id="{{ $idPrefix }}secondary_unit" name="secondary_unit" type="text" list="{{ $idPrefix }}units_list"
                       value="{{ $initialSecondaryUnit }}" placeholder="Ex: carton..."
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-xs focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
            </div>
            <div>
                <x-input-label :for="$idPrefix.'unit_conversion_rate'" value="1 gros = X unités" />
                <input id="{{ $idPrefix }}unit_conversion_rate" name="unit_conversion_rate" type="number" min="1"
                       value="{{ $initialRate }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-xs focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
            </div>
            <div>
                <x-input-label :for="$idPrefix.'secondary_unit_price'" value="Prix gros (FCFA)" />
                <input id="{{ $idPrefix }}secondary_unit_price" name="secondary_unit_price" type="number" min="0"
                       value="{{ old('secondary_unit_price') }}" placeholder="Optionnel"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-xs focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
            </div>
        </div>

        {{-- Dates distinctes & Garantie --}}
        <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <x-input-label :for="$idPrefix.'purchase_date'" value="Date d'achat / réception" />
                <input id="{{ $idPrefix }}purchase_date" name="purchase_date" type="date"
                       value="{{ old('purchase_date') }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#F97316] focus:ring-[#F97316]" />
                <x-input-error :messages="$errors->get('purchase_date')" class="mt-1" />
            </div>

            <div>
                <x-input-label value="Date d'enregistrement" />
                <div class="mt-1 h-[38px] px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 flex items-center justify-between">
                    <span class="font-semibold">{{ now()->format('d/m/Y') }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 text-[10px] font-bold">Auto</span>
                </div>
            </div>

            <div>
                <x-input-label :for="$idPrefix.'expiry_date'" value="Date de péremption (facultative)" />
                <input id="{{ $idPrefix }}expiry_date" name="expiry_date" type="date"
                       value="{{ old('expiry_date') }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#F97316] focus:ring-[#F97316]" />
                <x-input-error :messages="$errors->get('expiry_date')" class="mt-1" />
            </div>

            <div>
                <x-input-label :for="$idPrefix.'warranty_months'" value="Garantie (mois, facultative)" />
                <input id="{{ $idPrefix }}warranty_months" name="warranty_months" type="number" min="0" max="120"
                       value="{{ old('warranty_months', 0) }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm text-sm focus:border-[#F97316] focus:ring-[#F97316]" />
            </div>
        </div>

        {{-- Photo du produit --}}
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
                    <label :for="$id('photo-input')"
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
                <input :id="$id('photo-input')" x-ref="photoInput" name="photo" type="file"
                       accept="image/jpeg,image/png,image/webp"
                       @change="onPhotoSelected($event)"
                       class="sr-only" />
                <p class="text-[11px] text-slate-500">JPEG, PNG ou WebP (max 2 Mo).</p>
                <x-input-error :messages="$errors->get('photo')" class="mt-1" />
            </div>
        </div>
    </div>
</div>

@once
    <script>
        function productCreateFormState(cfg) {
            let webcam = null;

            const existingBrands = Array.isArray(cfg.brands) ? cfg.brands : [];
            const subcategoriesMap = cfg.subcategoriesByCategory || {};
            const initSub = String(cfg.initialSubcategory || '');
            const initCat = String(cfg.initialCategoryId || '');
            const initBrand = String(cfg.initialBrand || '');

            const initSubList = initCat && Array.isArray(subcategoriesMap[initCat]) ? subcategoriesMap[initCat] : [];
            const initCustomSub = initSub !== '' && !initSubList.includes(initSub);
            const initCustomBrand = initBrand !== '' && !existingBrands.includes(initBrand);

            return {
                categoryId: initCat,
                subcategorySelect: initCustomSub ? '__new__' : initSub,
                customSubcategoryMode: initCustomSub,
                customSubcategoryText: initCustomSub ? initSub : '',
                brandSelect: initCustomBrand ? '__new__' : initBrand,
                customBrandMode: initCustomBrand,
                customBrandText: initCustomBrand ? initBrand : '',

                purchasePrice: Number(cfg.initialPurchasePrice ?? 0) || 0,
                salePrice: Number(cfg.initialSalePrice ?? 0) || 0,
                promoPrice: cfg.initialPromoPrice ?? '',

                stockQty: Number(cfg.initialStockQuantity ?? 0) || 0,
                stockAlert: Number(cfg.initialStockAlert ?? 5) || 0,
                unitValue: String(cfg.initialUnit || 'pièce'),

                barcode: cfg.initialBarcode || '',
                barcodeType: cfg.initialBarcodeType || 'AUTO',
                usbHidEnabled: true,
                btHidEnabled: true,
                scannerNotice: '',
                cameraOpen: false,
                cameras: [],
                selectedCameraId: '',
                cameraError: '',
                existingProduct: null,
                generating: false,
                photoPreviewUrl: null,
                advancedOpen: Boolean(cfg.initiallyAdvancedOpen),
                submitting: false,
                inDrawer: Boolean(cfg.inDrawer),

                init() {
                    if (window.StockProScanner) {
                        window.StockProScanner.attachHidScanner({
                            isEnabled: () => (this.usbHidEnabled || this.btHidEnabled) && (!this.inDrawer || Boolean(window.__spDrawerOpen)),
                            onScan: (code) => {
                                this.applyScannedCode(code);
                            },
                        });
                    }
                    if (this.barcode) {
                        this.checkDuplicate();
                    }
                },

                get availableSubcategories() {
                    if (!this.categoryId) return [];
                    return Array.isArray(subcategoriesMap[String(this.categoryId)])
                        ? subcategoriesMap[String(this.categoryId)]
                        : [];
                },

                get subcategoryValue() {
                    return this.customSubcategoryMode
                        ? String(this.customSubcategoryText || '').trim()
                        : String(this.subcategorySelect || '');
                },

                get brandValue() {
                    return this.customBrandMode
                        ? String(this.customBrandText || '').trim()
                        : String(this.brandSelect || '');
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

                resetSubcategorySelect() {
                    this.customSubcategoryMode = false;
                    this.customSubcategoryText = '';
                    this.subcategorySelect = '';
                },

                onBrandSelectChange() {
                    if (this.brandSelect === '__new__') {
                        this.customBrandMode = true;
                        this.$nextTick(() => this.$refs.customBrandInput?.focus());
                    }
                },

                resetBrandSelect() {
                    this.customBrandMode = false;
                    this.customBrandText = '';
                    this.brandSelect = '';
                },

                get marginFcfa() {
                    const p = Number(this.purchasePrice) || 0;
                    const s = Number(this.salePrice) || 0;
                    return s - p;
                },

                get marginRate() {
                    const s = Number(this.salePrice) || 0;
                    if (s <= 0) return 0;
                    return Math.round((this.marginFcfa / s) * 1000) / 10;
                },

                toggleUsbScanner() {
                    this.usbHidEnabled = !this.usbHidEnabled;
                    this.scannerNotice = this.usbHidEnabled
                        ? 'Lecteur USB prêt — scannez un code'
                        : 'Lecteur USB désactivé';
                    if (this.usbHidEnabled) {
                        this.$nextTick(() => this.$refs.barcodeInput?.focus());
                    }
                },

                toggleBluetoothScanner() {
                    this.btHidEnabled = !this.btHidEnabled;
                    this.scannerNotice = this.btHidEnabled
                        ? 'Lecteur Bluetooth (HID) prêt — scannez un code'
                        : 'Lecteur Bluetooth désactivé';
                    if (this.btHidEnabled) {
                        this.$nextTick(() => this.$refs.barcodeInput?.focus());
                    }
                },

                prefillBarcode(code) {
                    this.applyScannedCode(code);
                },

                applyScannedCode(code) {
                    this.barcode = String(code || '').trim();
                    if (window.StockProScanner) {
                        this.barcodeType = window.StockProScanner.detectBarcodeFormat(this.barcode);
                        window.StockProScanner.playScanBeep(true);
                    }
                    this.checkDuplicate();
                },

                onBarcodeChanged() {
                    const clean = String(this.barcode || '').trim();
                    if (clean && window.StockProScanner && this.barcodeType === 'AUTO') {
                        this.barcodeType = window.StockProScanner.detectBarcodeFormat(clean);
                    }
                    this.checkDuplicate();
                },

                async checkDuplicate() {
                    const clean = String(this.barcode || '').trim();
                    if (!clean) {
                        this.existingProduct = null;
                        return;
                    }
                    try {
                        const res = await fetch(`${cfg.lookupUrl}?code=${encodeURIComponent(clean)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.existingProduct = data.found ? data.product : null;
                    } catch {
                        this.existingProduct = null;
                    }
                },

                async generateInternalBarcode() {
                    this.generating = true;
                    try {
                        const res = await fetch(cfg.generateUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': cfg.csrfToken,
                                'Accept': 'application/json',
                            },
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.barcode) {
                            this.barcode = data.barcode;
                            this.barcodeType = data.barcode_type || 'EAN13';
                            this.existingProduct = null;
                            this.scannerNotice = 'Code-barres interne généré';
                            if (window.StockProScanner) {
                                window.StockProScanner.playScanBeep(true);
                            }
                        }
                    } finally {
                        this.generating = false;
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
                            this.$refs.videoEl,
                            this.selectedCameraId,
                            (code) => {
                                this.applyScannedCode(code);
                                this.stopCamera();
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

                onPhotoSelected(event) {
                    const file = event.target?.files?.[0];
                    if (this.photoPreviewUrl) {
                        URL.revokeObjectURL(this.photoPreviewUrl);
                        this.photoPreviewUrl = null;
                    }
                    if (file) {
                        this.photoPreviewUrl = URL.createObjectURL(file);
                    }
                },

                clearPhoto() {
                    if (this.photoPreviewUrl) {
                        URL.revokeObjectURL(this.photoPreviewUrl);
                        this.photoPreviewUrl = null;
                    }
                    if (this.$refs.photoInput) {
                        this.$refs.photoInput.value = '';
                    }
                },

                handleSubmit(event) {
                    if (this.submitting) {
                        event.preventDefault();
                        return;
                    }
                    this.submitting = true;
                },
            };
        }
    </script>
@endonce
