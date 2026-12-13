<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Nouvelle vente (Caisse / POS)" subtitle="Scanner caméra, lecteur USB/Bluetooth et encaissement rapide" icon="shopping-cart" color="#EC4899">
            <a href="{{ route('sales.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Historique</span>
            </a>
        </x-module-header>
    </x-slot>

    <style>[x-cloak] { display: none !important; }</style>

    <div class="py-6">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">

            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded text-sm">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('sales.store') }}" x-data="saleForm()" @submit="submitting = true" class="space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                {{-- Recherche rapide / Scanner Webcam & USB-Bluetooth --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-4 space-y-3 relative">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="block text-sm font-bold text-[#101d35]">
                            Scanner ou rechercher un produit (code-barres, référence, nom)
                        </label>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <div class="inline-flex rounded-lg bg-slate-100 p-1 font-semibold">
                                <button type="button" @click="setScanMode('hid')"
                                        :class="scanMode === 'hid' ? 'bg-[#101d35] text-white' : 'text-slate-600'"
                                        class="px-2.5 py-1 rounded-md transition">USB / Bluetooth</button>
                                <button type="button" @click="setScanMode('camera')"
                                        :class="scanMode === 'camera' ? 'bg-[#101d35] text-white' : 'text-slate-600'"
                                        class="px-2.5 py-1 rounded-md transition">Caméra</button>
                                <button type="button" @click="setScanMode('manual')"
                                        :class="scanMode === 'manual' ? 'bg-[#101d35] text-white' : 'text-slate-600'"
                                        class="px-2.5 py-1 rounded-md transition">Manuel</button>
                            </div>
                            <label x-show="scanMode === 'hid'" class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-900 px-2.5 py-1.5 rounded-lg border border-emerald-200 cursor-pointer font-semibold">
                                <input type="checkbox" x-model="hidEnabled" class="rounded border-emerald-400 text-[#18bd8b] focus:ring-[#18bd8b]">
                                <span>Scanner actif</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <input type="text" x-model="query" autocomplete="off" autofocus data-scanner-target
                               @keydown.enter.prevent="addFirstMatch()" @keydown.escape="query = ''"
                               placeholder="Tapez un nom/référence, ou scannez un code-barres (USB, Bluetooth ou Caméra)..."
                               class="flex-1 min-w-[220px] border-gray-300 rounded-md shadow-sm text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        <button type="button" @click="setScanMode(cameraOpen ? 'hid' : 'camera')"
                                class="px-3.5 py-2 rounded-md text-xs font-bold transition"
                                :class="cameraOpen ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-[#18bd8b] text-[#101d35] hover:bg-[#42dfad]'">
                            <span x-text="cameraOpen ? 'Arrêter la caméra' : 'Scanner avec la caméra'"></span>
                        </button>
                    </div>

                    {{-- Feedback instantané du scanner (succès / erreur code inconnu / rupture) --}}
                    <div x-show="scanFeedback" x-cloak
                         class="px-3 py-2 rounded-lg text-xs font-semibold border"
                         :class="scanFeedbackType === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'"
                         x-text="scanFeedback"></div>

                    {{-- Caméra continue en caisse --}}
                    <div x-show="cameraOpen" x-cloak class="bg-[#101d35] text-white rounded-xl p-3 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-[#42dfad]">Caméra active en continu — scannez vos articles à la chaîne</span>
                            <div class="flex items-center gap-2">
                                <select x-show="cameras.length > 1" x-model="selectedCameraId" @change="restartCamera()"
                                        class="rounded bg-[#172b49] border border-white/20 text-white text-xs py-1 px-2">
                                    <template x-for="cam in cameras" :key="cam.deviceId">
                                        <option :value="cam.deviceId" x-text="cam.label"></option>
                                    </template>
                                </select>
                                <button type="button" @click="restartCamera()" class="px-2.5 py-1 rounded bg-white/10 hover:bg-white/20 font-semibold">Redémarrer</button>
                                <button type="button" @click="stopCamera()" class="px-2.5 py-1 rounded bg-red-600 hover:bg-red-700 font-semibold">Arrêter</button>
                            </div>
                        </div>
                        <div x-show="cameraError" class="p-2.5 rounded bg-red-500/20 border border-red-400 text-red-100 text-xs" x-text="cameraError"></div>
                        <div class="max-w-sm mx-auto rounded-lg overflow-hidden bg-black aspect-video">
                            <video x-ref="posVideoEl" class="w-full h-full object-cover" autoplay muted playsinline></video>
                        </div>
                    </div>

                    <div x-show="query.trim() !== ''" x-cloak
                         class="absolute z-10 left-4 right-4 mt-1 bg-white border border-gray-200 rounded-md shadow-lg max-h-64 overflow-y-auto">
                        <template x-for="p in matches" :key="p.id">
                            <button type="button" @click="addProduct(p)"
                                    class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex justify-between gap-4">
                                <span>
                                    <span class="font-medium" x-text="p.designation"></span>
                                    <span class="text-gray-500" x-text="p.reference ? '· ' + p.reference : ''"></span>
                                    <span class="text-xs text-slate-400 font-mono" x-text="p.barcode ? ' [' + p.barcode + ']' : ''"></span>
                                </span>
                                <span class="text-gray-600 whitespace-nowrap">
                                    <span x-text="format(p.price)"></span> FCFA · stock <span x-text="p.stock"></span> <span x-text="p.unit || ''"></span>
                                </span>
                            </button>
                        </template>
                        <div x-show="matches.length === 0" class="px-3 py-2 text-sm text-gray-500">Aucun produit trouvé.</div>
                    </div>
                </div>

                {{-- Panier --}}
                <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-3 py-2">Produit</th>
                                <th class="px-3 py-2 text-right">Prix (FCFA)</th>
                                <th class="px-3 py-2">Qté</th>
                                <th class="px-3 py-2">Remise ligne (FCFA)</th>
                                <th class="px-3 py-2 text-right">Sous-total</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <template x-for="(row, index) in rows" :key="row.product.id">
                                <tr>
                                    <td class="px-3 py-2">
                                        <div class="font-medium" x-text="row.product.designation"></div>
                                        <div class="text-xs text-gray-500">
                                            <span x-text="row.product.reference || '—'"></span> · stock : <span x-text="row.product.stock"></span>
                                        </div>
                                        <input type="hidden" :name="`items[${index}][product_id]`" :value="row.product.id">
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap" x-text="format(row.product.price)"></td>
                                    <td class="px-3 py-2">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <input type="number" min="1" :max="row.product.stock" x-model.number="row.quantity"
                                                   @change="normalize(row)" :name="`items[${index}][quantity]`" required
                                                   class="w-20 border-gray-300 rounded-md text-sm py-1">
                                            <span class="text-xs text-gray-500" x-text="row.product.unit || ''"></span>
                                            <template x-if="row.product.secondary_unit && row.product.unit_conversion_rate > 1">
                                                <button type="button" @click="addSecondaryUnit(row)"
                                                        class="px-2 py-0.5 rounded bg-slate-100 hover:bg-[#18bd8b]/20 text-[11px] font-semibold text-[#101d35] border border-slate-200">
                                                    +1 <span x-text="row.product.secondary_unit"></span> (<span x-text="row.product.unit_conversion_rate"></span>)
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" min="0" x-model.number="row.discount"
                                               @change="normalize(row)" :name="`items[${index}][discount]`"
                                               class="w-28 border-gray-300 rounded-md text-sm py-1">
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap font-medium" x-text="format(lineTotal(row))"></td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" @click="removeRow(index)" class="text-red-600 hover:underline">Retirer</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="rows.length === 0">
                                <td colspan="6" class="px-3 py-6 text-center text-gray-500">
                                    Aucun produit ajouté. Utilisez la recherche ou le scanner ci-dessus.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Client, paiement, remise globale, monnaie à rendre --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-5 grid md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div>
                            <label for="client_id" class="block text-sm font-medium text-gray-700">
                                Client <span x-show="paymentMethod === 'credit' || balance > 0" class="text-red-600">(obligatoire si crédit / reste à payer)</span>
                            </label>
                            <select id="client_id" name="client_id" x-model="clientId" :required="paymentMethod === 'credit' || balance > 0"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">Client comptant (anonyme)</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client['id'] }}">
                                        {{ $client['name'] }}@if ($client['phone']) — {{ $client['phone'] }}@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="payment_method" class="block text-sm font-medium text-gray-700">Mode de paiement</label>
                            <select id="payment_method" name="payment_method" x-model="paymentMethod" required
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                @forelse ($paymentMethods as $pm)
                                    <option value="{{ $pm->code }}">{{ $pm->name }}</option>
                                @empty
                                    <option value="cash">Espèces</option>
                                    <option value="mtn_momo">MTN Mobile Money</option>
                                    <option value="moov_money">Moov Money</option>
                                    <option value="celtiis">Celtiis</option>
                                    <option value="bank_transfer">Virement bancaire</option>
                                    <option value="credit">Crédit</option>
                                @endforelse
                            </select>
                        </div>

                        <div x-show="!['cash', 'especes', 'credit'].includes(paymentMethod)" x-cloak>
                            <label for="transaction_reference" class="block text-sm font-medium text-gray-700">Référence de transaction (Mobile Money / Virement)</label>
                            <input id="transaction_reference" name="transaction_reference" type="text"
                                   value="{{ old('transaction_reference') }}"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>

                        <div x-show="balance > 0" x-cloak>
                            <label for="due_date" class="block text-sm font-medium text-gray-700">Date d'échéance du crédit (facultatif)</label>
                            <input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="global_discount" class="block text-sm font-medium text-gray-700">Réduction commerciale (FCFA)</label>
                                <input id="global_discount" name="global_discount" type="number" min="0"
                                       x-model.number="globalDiscount" @change="clampGlobalDiscount()"
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                            </div>

                            <div>
                                <label for="amount_tendered" class="block text-sm font-medium text-gray-700">Montant reçu du client (FCFA)</label>
                                <input id="amount_tendered" name="amount_tendered" type="number" min="0" required
                                       x-model.number="amountTendered" @input="tenderTouched = true"
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <input type="hidden" name="amount_paid" :value="amountPaid">
                            </div>
                        </div>

                        <div class="border-t pt-3 space-y-1.5 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Sous-total brut</span><span><span x-text="format(grossTotal)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between text-gray-600" x-show="globalDiscount > 0" x-cloak>
                                <span>Réduction commerciale</span><span>- <span x-text="format(globalDiscount)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold text-[#101d35]">
                                <span>Total net à payer</span><span><span x-text="format(total)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between text-gray-700">
                                <span>Montant encaissé</span><span><span x-text="format(amountPaid)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between font-bold text-emerald-700" x-show="changeDue > 0" x-cloak>
                                <span>Monnaie à rendre</span><span><span x-text="format(changeDue)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between font-semibold" :class="balance > 0 ? 'text-red-600' : 'text-emerald-700'">
                                <span>Reste à payer (dette)</span><span><span x-text="format(balance)"></span> FCFA</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('sales.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" :disabled="rows.length === 0 || submitting"
                            class="inline-flex items-center px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest disabled:opacity-50 disabled:cursor-not-allowed">
                        Valider et enregistrer la vente
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function saleForm() {
            const products = @json($products);
            const promotions = @json($promotions ?? []);
            const oldItems = @json(old('items', []));
            const defaultMethod = @json(old('payment_method', $paymentMethods->firstWhere('is_default', true)?->code ?? 'cash'));
            const lookupUrl = @json(route('api.products.by-barcode'));
            let posWebcam = null;
            let detachPosHid = null;

            return {
                products,
                query: '',
                rows: [],
                clientId: @json((string) old('client_id', '')),
                paymentMethod: defaultMethod,
                globalDiscount: @json((int) old('global_discount', 0)),
                amountTendered: @json((int) old('amount_tendered', old('amount_paid', 0))),
                tenderTouched: {{ old('amount_tendered') !== null || old('amount_paid') !== null ? 'true' : 'false' }},
                submitting: false,
                scanMode: 'hid',
                hidEnabled: true,
                cameraOpen: false,
                cameras: [],
                selectedCameraId: '',
                cameraError: '',
                scanFeedback: '',
                scanFeedbackType: 'success',

                init() {
                    oldItems.forEach(it => {
                        const p = this.products.find(x => String(x.id) === String(it.product_id));
                        if (p) {
                            this.rows.push({ product: p, quantity: Number(it.quantity) || 1, discount: Number(it.discount) || 0 });
                        }
                    });

                    this.$watch('total', () => this.syncTendered());
                    this.$watch('paymentMethod', () => { this.tenderTouched = false; this.syncTendered(); });

                    if (window.StockProScanner) {
                        detachPosHid = window.StockProScanner.attachHidScanner({
                            isEnabled: () => this.scanMode === 'hid' && this.hidEnabled,
                            onScan: (code) => this.handleScannedCode(code),
                        });
                    }

                    if (new URLSearchParams(window.location.search).get('scan') === 'camera') {
                        this.setScanMode('camera');
                    }
                },

                async setScanMode(mode) {
                    this.scanMode = mode;
                    if (mode === 'camera') {
                        this.cameraOpen = true;
                        this.cameraError = '';
                        await this.$nextTick();
                        await this.startCamera();
                    } else {
                        this.stopCamera();
                    }
                },

                async startCamera() {
                    if (!window.StockProScanner) {
                        this.cameraError = 'Module caméra non chargé.';
                        return;
                    }
                    posWebcam = posWebcam || window.StockProScanner.createWebcamScanner();
                    try {
                        await posWebcam.startSmart(
                            this.$refs.posVideoEl,
                            this.selectedCameraId,
                            (code) => this.handleScannedCode(code),
                            (cams, chosenId) => {
                                this.cameras = cams;
                                if (chosenId && !this.selectedCameraId) {
                                    this.selectedCameraId = chosenId;
                                }
                            }
                        );
                    } catch (err) {
                        this.cameraError = posWebcam.friendlyError(err);
                    }
                },

                async restartCamera() {
                    if (posWebcam) posWebcam.stop();
                    this.cameraError = '';
                    await this.startCamera();
                },

                stopCamera() {
                    if (posWebcam) posWebcam.stop();
                    this.cameraOpen = false;
                    if (this.scanMode === 'camera') this.scanMode = 'hid';
                },

                async handleScannedCode(rawCode) {
                    const clean = String(rawCode || '').trim();
                    if (!clean) return;
                    const lower = clean.toLowerCase();

                    let p = this.products.find(x =>
                        String(x.barcode || '').trim() === clean ||
                        String(x.reference || '').trim().toLowerCase() === lower
                    );

                    if (!p) {
                        try {
                            const res = await fetch(`${lookupUrl}?code=${encodeURIComponent(clean)}`, {
                                headers: { 'Accept': 'application/json' },
                            });
                            if (res.ok) {
                                const data = await res.json();
                                if (data.found && data.product) {
                                    p = {
                                        id: data.product.id,
                                        designation: data.product.designation,
                                        reference: data.product.reference,
                                        barcode: data.product.barcode,
                                        price: Number(data.product.sale_price),
                                        stock: Number(data.product.stock_quantity),
                                        unit: data.product.unit,
                                        secondary_unit: data.product.secondary_unit,
                                        unit_conversion_rate: Number(data.product.unit_conversion_rate || 1),
                                    };
                                    this.products.push(p);
                                }
                            }
                        } catch {
                            // fallback handled below
                        }
                    }

                    if (!p) {
                        this.scanFeedbackType = 'error';
                        this.scanFeedback = `Code inconnu : « ${clean} » introuvable dans votre catalogue.`;
                        if (window.StockProScanner) window.StockProScanner.playScanBeep(false);
                        return;
                    }

                    this.addProduct(p, true);
                },

                get matches() {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return [];
                    return this.products.filter(p =>
                        (p.designation || '').toLowerCase().includes(q) ||
                        (p.reference || '').toLowerCase().includes(q) ||
                        (p.barcode || '').toLowerCase().includes(q)
                    ).slice(0, 8);
                },

                addFirstMatch() {
                    const clean = this.query.trim();
                    if (!clean) return;
                    const lower = clean.toLowerCase();
                    const exact = this.products.find(p =>
                        String(p.barcode || '').trim() === clean || String(p.reference || '').trim().toLowerCase() === lower
                    );
                    const p = exact || this.matches[0];
                    if (p) {
                        this.addProduct(p, true);
                    } else {
                        this.handleScannedCode(clean);
                    }
                },

                promoDiscountFor(p, qty) {
                    let best = 0;
                    for (const pr of promotions) {
                        if (qty < Number(pr.min_quantity || 1)) continue;
                        if (pr.product_id && Number(pr.product_id) !== Number(p.id)) continue;
                        if (pr.category_id && Number(pr.category_id) !== Number(p.category_id)) continue;
                        const gross = Number(p.price) * qty;
                        const d = pr.discount_type === 'percent'
                            ? Math.round((gross * Number(pr.discount_value)) / 100)
                            : Number(pr.discount_value) * qty;
                        if (d > best) best = Math.min(gross, d);
                    }
                    return best;
                },

                addProduct(p, fromScanner = false) {
                    if (Number(p.stock) <= 0) {
                        this.scanFeedbackType = 'error';
                        this.scanFeedback = `Rupture de stock pour ${p.designation} (stock disponible : 0).`;
                        if (fromScanner && window.StockProScanner) window.StockProScanner.playScanBeep(false);
                        this.query = '';
                        return;
                    }

                    const existing = this.rows.find(r => r.product.id === p.id);
                    if (existing) {
                        if (existing.quantity < p.stock) {
                            existing.quantity++;
                            existing.discount = this.promoDiscountFor(p, existing.quantity) || existing.discount;
                            this.scanFeedbackType = 'success';
                            this.scanFeedback = `Quantité augmentée : ${p.designation} (${existing.quantity} / ${p.stock} ${p.unit || ''}).`;
                            if (fromScanner && window.StockProScanner) window.StockProScanner.playScanBeep(true);
                        } else {
                            this.scanFeedbackType = 'error';
                            this.scanFeedback = `Stock maximum atteint pour ${p.designation} (${p.stock} ${p.unit || ''}).`;
                            if (fromScanner && window.StockProScanner) window.StockProScanner.playScanBeep(false);
                        }
                    } else {
                        const autoDisc = this.promoDiscountFor(p, 1);
                        this.rows.push({ product: p, quantity: 1, discount: autoDisc });
                        this.scanFeedbackType = 'success';
                        this.scanFeedback = `Ajouté au panier : ${p.designation} (${this.format(p.price)} FCFA).`;
                        if (fromScanner && window.StockProScanner) window.StockProScanner.playScanBeep(true);
                    }
                    this.query = '';
                },

                addSecondaryUnit(row) {
                    const rate = Math.max(1, Number(row.product.unit_conversion_rate || 1));
                    const next = Math.min(row.product.stock, Number(row.quantity || 0) + rate);
                    row.quantity = next;
                    this.normalize(row);
                },

                removeRow(index) { this.rows.splice(index, 1); },

                lineGross(row) { return row.product.price * (Number(row.quantity) || 0); },
                lineTotal(row) { return Math.max(0, this.lineGross(row) - (Number(row.discount) || 0)); },

                normalize(row) {
                    let q = parseInt(row.quantity) || 1;
                    row.quantity = Math.min(Math.max(q, 1), row.product.stock);
                    let d = parseInt(row.discount) || 0;
                    row.discount = Math.min(Math.max(d, 0), this.lineGross(row));
                },

                get grossTotal() { return this.rows.reduce((s, r) => s + this.lineTotal(r), 0); },
                clampGlobalDiscount() {
                    let g = parseInt(this.globalDiscount) || 0;
                    this.globalDiscount = Math.min(Math.max(g, 0), this.grossTotal);
                },
                get total() {
                    const g = Math.min(Math.max(parseInt(this.globalDiscount) || 0, 0), this.grossTotal);
                    return Math.max(0, this.grossTotal - g);
                },
                get amountPaid() {
                    const tendered = Math.max(parseInt(this.amountTendered) || 0, 0);
                    return Math.min(tendered, this.total);
                },
                get changeDue() {
                    const tendered = Math.max(parseInt(this.amountTendered) || 0, 0);
                    return Math.max(0, tendered - this.total);
                },
                get balance() { return Math.max(0, this.total - this.amountPaid); },

                syncTendered() {
                    if (!this.tenderTouched) {
                        this.amountTendered = this.paymentMethod === 'credit' ? 0 : this.total;
                    }
                },

                format(value) { return new Intl.NumberFormat('fr-FR').format(value || 0); },
            };
        }
    </script>
</x-app-layout>
