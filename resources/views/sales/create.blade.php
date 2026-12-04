<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nouvelle vente</h2>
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

                {{-- Recherche rapide / Code-barres --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-4 relative">
                    <label class="block text-sm font-medium text-gray-700">
                        Ajouter un produit (désignation, référence ou code-barres)
                    </label>
                    <input type="text" x-model="query" autocomplete="off" autofocus
                           @keydown.enter.prevent="addFirstMatch()" @keydown.escape="query = ''"
                           placeholder="Tapez un nom, ou scannez un code-barres puis Entrée..."
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">

                    <div x-show="query.trim() !== ''" x-cloak
                         class="absolute z-10 left-4 right-4 mt-1 bg-white border border-gray-200 rounded-md shadow-lg max-h-64 overflow-y-auto">
                        <template x-for="p in matches" :key="p.id">
                            <button type="button" @click="addProduct(p)"
                                    class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex justify-between gap-4">
                                <span>
                                    <span class="font-medium" x-text="p.designation"></span>
                                    <span class="text-gray-500" x-text="p.reference ? '· ' + p.reference : ''"></span>
                                </span>
                                <span class="text-gray-600 whitespace-nowrap">
                                    <span x-text="format(p.price)"></span> FCFA · stock <span x-text="p.stock"></span>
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
                                        <input type="number" min="1" :max="row.product.stock" x-model.number="row.quantity"
                                               @change="normalize(row)" :name="`items[${index}][quantity]`" required
                                               class="w-20 border-gray-300 rounded-md text-sm py-1">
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
            const oldItems = @json(old('items', []));
            const defaultMethod = @json(old('payment_method', $paymentMethods->firstWhere('is_default', true)?->code ?? 'cash'));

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

                init() {
                    oldItems.forEach(it => {
                        const p = this.products.find(x => String(x.id) === String(it.product_id));
                        if (p) {
                            this.rows.push({ product: p, quantity: Number(it.quantity) || 1, discount: Number(it.discount) || 0 });
                        }
                    });

                    this.$watch('total', () => this.syncTendered());
                    this.$watch('paymentMethod', () => { this.tenderTouched = false; this.syncTendered(); });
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
                    const q = this.query.trim().toLowerCase();
                    const exact = this.products.find(p =>
                        (p.barcode || '').toLowerCase() === q || (p.reference || '').toLowerCase() === q
                    );
                    const p = exact || this.matches[0];
                    if (p) this.addProduct(p);
                },

                addProduct(p) {
                    const existing = this.rows.find(r => r.product.id === p.id);
                    if (existing) {
                        if (existing.quantity < p.stock) existing.quantity++;
                    } else {
                        this.rows.push({ product: p, quantity: 1, discount: 0 });
                    }
                    this.query = '';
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
