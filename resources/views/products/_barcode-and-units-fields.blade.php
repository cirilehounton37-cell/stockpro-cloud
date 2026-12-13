@php
    $editingProductId = $product->id ?? null;
    $initialBarcode = old('barcode', $product->barcode ?? request('barcode', ''));
    $initialBarcodeType = old('barcode_type', $product->barcode_type ?? 'AUTO');
    $initialUnit = old('unit', $product->unit ?? ($units[0] ?? 'pièce'));
    $initialSecondaryUnit = old('secondary_unit', $product->secondary_unit ?? '');
    $initialRate = old('unit_conversion_rate', $product->unit_conversion_rate ?? 1);
@endphp

<div x-data="productBarcodeWidget({
        initialBarcode: @js((string) $initialBarcode),
        initialType: @js((string) $initialBarcodeType),
        currentProductId: @js($editingProductId),
        lookupUrl: @js(route('api.products.by-barcode')),
        generateUrl: @js(route('api.products.generate-barcode')),
        csrfToken: @js(csrf_token()),
     })"
     x-init="init()"
     class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
        <div>
            <h3 class="text-sm font-bold text-[#101d35]">Code-barres &amp; Scanner (Webcam / USB / Bluetooth)</h3>
            <p class="text-xs text-slate-500">Saisissez manuellement, scannez par caméra/lecteur physique ou générez un code interne.</p>
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 bg-white px-3 py-1.5 rounded-lg border border-slate-200 cursor-pointer">
            <input type="checkbox" x-model="hidEnabled" class="rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
            <span>Lecteur USB / Bluetooth actif</span>
        </label>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        <div class="md:col-span-2">
            <x-input-label for="barcode" value="Code-barres (les zéros initiaux sont conservés)" />
            <div class="mt-1 flex flex-wrap gap-2">
                <input id="barcode" name="barcode" type="text" x-model="barcode"
                       @change="onBarcodeChanged()" @keydown.enter.prevent="onBarcodeChanged()"
                       placeholder="Scannez ou saisissez un code EAN-13, Code 128..."
                       class="flex-1 min-w-[180px] rounded-md border-gray-300 shadow-sm text-sm font-mono focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                <button type="button" @click="toggleCamera()"
                        class="px-3 py-2 rounded-lg text-xs font-bold transition"
                        :class="cameraOpen ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-[#101d35] text-white hover:bg-[#172b49]'">
                    <span x-text="cameraOpen ? 'Arrêter la caméra' : 'Scanner avec la caméra'"></span>
                </button>
                <button type="button" @click="generateInternalBarcode()" :disabled="generating"
                        class="px-3 py-2 rounded-lg bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] text-xs font-bold transition disabled:opacity-50">
                    Générer code interne
                </button>
            </div>
            <x-input-error :messages="$errors->get('barcode')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="barcode_type" value="Format du code" />
            <select id="barcode_type" name="barcode_type" x-model="barcodeType"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                @foreach ($barcodeFormats as $fmtCode => $fmtLabel)
                    <option value="{{ $fmtCode }}">{{ $fmtLabel }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('barcode_type')" class="mt-2" />
        </div>
    </div>

    {{-- Alerte si doublon détecté --}}
    <div x-show="existingProduct" x-cloak class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs space-y-1">
        <div class="font-bold">Attention : ce code-barres existe déjà dans votre catalogue !</div>
        <div>
            Produit : <strong x-text="existingProduct?.designation"></strong>
            <span x-show="existingProduct?.reference"> · Réf : <span x-text="existingProduct?.reference"></span></span>
            · Prix : <span x-text="Number(existingProduct?.sale_price || 0).toLocaleString('fr-FR')"></span> FCFA
            · Stock : <span x-text="existingProduct?.stock_quantity"></span>
        </div>
        <div class="flex gap-3 pt-1">
            <a :href="existingProduct?.show_url" class="font-bold text-[#101d35] underline">Voir la fiche</a>
            <a :href="existingProduct?.edit_url" class="font-bold text-emerald-700 underline">Modifier ce produit</a>
        </div>
    </div>

    {{-- Zone caméra en direct --}}
    <div x-show="cameraOpen" x-cloak class="bg-[#101d35] text-white rounded-xl p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs font-semibold text-[#42dfad]">Caméra en direct — placez le code-barres devant l'objectif</div>
            <div class="flex items-center gap-2">
                <select x-show="cameras.length > 1" x-model="selectedCameraId" @change="restartCamera()"
                        class="rounded-lg bg-[#172b49] border border-white/20 text-white text-xs py-1 px-2">
                    <template x-for="cam in cameras" :key="cam.deviceId">
                        <option :value="cam.deviceId" x-text="cam.label"></option>
                    </template>
                </select>
                <button type="button" @click="restartCamera()" class="px-2.5 py-1 rounded bg-white/10 hover:bg-white/20 text-xs font-semibold">
                    Redémarrer
                </button>
                <button type="button" @click="stopCamera()" class="px-2.5 py-1 rounded bg-red-600 hover:bg-red-700 text-xs font-semibold">
                    Arrêter
                </button>
            </div>
        </div>

        <div x-show="cameraError" class="p-3 rounded-lg bg-red-500/20 border border-red-400 text-red-100 text-xs" x-text="cameraError"></div>

        <div class="relative max-w-md mx-auto rounded-lg overflow-hidden bg-black aspect-video flex items-center justify-center">
            <video x-ref="videoEl" class="w-full h-full object-cover" autoplay muted playsinline></video>
        </div>
    </div>
</div>

{{-- Unités et conversion d'unités --}}
<div>
    <x-input-label for="unit" value="Unité principale (de vente / stock) *" />
    <input id="unit" name="unit" type="text" list="company-units-list" required value="{{ $initialUnit }}"
           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]" />
    <datalist id="company-units-list">
        @foreach ($units as $u)
            <option value="{{ $u }}">
        @endforeach
    </datalist>
    <x-input-error :messages="$errors->get('unit')" class="mt-2" />
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:col-span-2">
    <div>
        <x-input-label for="secondary_unit" value="Unité gros / achat (optionnel)" />
        <input id="secondary_unit" name="secondary_unit" type="text" list="company-units-list" value="{{ $initialSecondaryUnit }}"
               placeholder="Ex: carton, paquet..."
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]" />
        <x-input-error :messages="$errors->get('secondary_unit')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="unit_conversion_rate" value="1 unité gros = X unités" />
        <input id="unit_conversion_rate" name="unit_conversion_rate" type="number" min="1" value="{{ $initialRate }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]" />
        <x-input-error :messages="$errors->get('unit_conversion_rate')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="secondary_unit_price" value="Prix unité gros (optionnel, FCFA)" />
        <input id="secondary_unit_price" name="secondary_unit_price" type="number" min="0"
               value="{{ old('secondary_unit_price', $product->secondary_unit_price ?? '') }}"
               placeholder="Ex: prix carton complet"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]" />
        <x-input-error :messages="$errors->get('secondary_unit_price')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="warranty_months" value="Garantie (en mois, 0 = aucune)" />
        <input id="warranty_months" name="warranty_months" type="number" min="0" max="120"
               value="{{ old('warranty_months', $product->warranty_months ?? 0) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]" />
    </div>
    <div>
        <x-input-label for="expiry_date" value="Date de péremption (optionnelle)" />
        <input id="expiry_date" name="expiry_date" type="date"
               value="{{ old('expiry_date', isset($product?->expiry_date) ? $product->expiry_date->format('Y-m-d') : '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]" />
    </div>
</div>

<script>
    function productBarcodeWidget(cfg) {
        let webcam = null;
        let detachHid = null;

        return {
            barcode: cfg.initialBarcode || '',
            barcodeType: cfg.initialType || 'AUTO',
            hidEnabled: true,
            cameraOpen: false,
            cameras: [],
            selectedCameraId: '',
            cameraError: '',
            existingProduct: null,
            generating: false,

            init() {
                if (window.StockProScanner) {
                    detachHid = window.StockProScanner.attachHidScanner({
                        isEnabled: () => this.hidEnabled,
                        onScan: (code) => {
                            this.applyScannedCode(code);
                        },
                    });
                }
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
                    if (data.found && data.product && Number(data.product.id) !== Number(cfg.currentProductId)) {
                        this.existingProduct = data.product;
                    } else {
                        this.existingProduct = null;
                    }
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
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': cfg.csrfToken,
                        },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.barcode = data.barcode;
                        this.barcodeType = data.barcode_type || 'EAN13';
                        this.existingProduct = null;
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
        };
    }
</script>
