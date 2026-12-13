@php
    $inDrawer = (bool) ($inDrawer ?? false);
    $idPrefix = $inDrawer ? 'drawer_purchase_' : 'page_purchase_';
    $hasPurchaseErrors = ($errors->any() || session('error')) && (! $inDrawer || old('_drawer') === 'purchase_create');
@endphp

@if ($hasPurchaseErrors)
    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
        @if (session('error'))
            <div class="font-bold">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

{{-- 1. Fournisseur & Informations de l'achat (Orange) --}}
<section class="rounded-xl border border-[#FED7AA] bg-white overflow-hidden shadow-sm">
    <div class="px-4 py-2.5 bg-[#FFF7ED] border-b border-[#FED7AA] flex items-center gap-2.5">
        <span class="w-6 h-6 rounded-full bg-[#F97316] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="truck" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#9A3412]">Fournisseur &amp; référence facture</h3>
    </div>

    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div class="sm:col-span-2">
            <label for="{{ $idPrefix }}supplier_id" class="block text-xs font-bold text-slate-800 mb-1">
                Fournisseur <span class="text-red-500">*</span>
            </label>
            <select id="{{ $idPrefix }}supplier_id" name="supplier_id" x-model="supplierId" required
                    class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]">
                <option value="">Choisir un fournisseur</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier['id'] }}">
                        {{ $supplier['name'] }}@if ($supplier['phone']) — {{ $supplier['phone'] }}@endif
                    </option>
                @endforeach
            </select>
            @if (count($suppliers) === 0)
                <p class="mt-1.5 text-xs text-red-600">
                    Aucun fournisseur. <a href="{{ route('suppliers.index') }}" class="underline font-semibold">Créez-en un d'abord.</a>
                </p>
            @endif
        </div>

        <div>
            <label for="{{ $idPrefix }}purchase_date" class="block text-xs font-bold text-slate-800 mb-1">Date d'achat</label>
            <input id="{{ $idPrefix }}purchase_date" name="purchase_date" type="date"
                   value="{{ old('purchase_date', now()->format('Y-m-d')) }}"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]" />
        </div>

        <div>
            <label for="{{ $idPrefix }}invoice_number" class="block text-xs font-bold text-slate-800 mb-1">Numéro de facture</label>
            <input id="{{ $idPrefix }}invoice_number" name="invoice_number" type="text"
                   value="{{ old('invoice_number') }}" placeholder="Ex. FACT-F-2026-045"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]" />
        </div>

        <label class="sm:col-span-2 flex items-start gap-2 text-xs text-slate-700 pt-1 cursor-pointer">
            <input type="checkbox" name="order_only" value="1" @checked(old('order_only'))
                   class="mt-0.5 rounded border-slate-300 text-[#F97316] focus:ring-[#F97316]" />
            <span>Enregistrer comme <strong>Bon de commande</strong> (en attente, sans entrée en stock immédiate)</span>
        </label>
    </div>
</section>

{{-- 2. Produits de l'achat (Turquoise) --}}
<section class="rounded-xl border border-[#A5F3FC] bg-white overflow-visible shadow-sm">
    <div class="px-4 py-2.5 bg-[#ECFEFF] border-b border-[#A5F3FC] flex items-center gap-2.5 rounded-t-xl">
        <span class="w-6 h-6 rounded-full bg-[#06B6D4] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="package" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#155E75]">Produits achetés</h3>
    </div>

    <div class="p-4 space-y-3">
        <div class="relative">
            <label class="block text-xs font-bold text-slate-800 mb-1">
                Ajouter plusieurs produits (nom, référence ou code-barres)
            </label>
            <input type="text" x-model="query" autocomplete="off"
                   @keydown.enter.prevent="addFirstMatch()" @keydown.escape="query = ''"
                   placeholder="Rechercher un produit puis cliquer ou Entrée..."
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#06B6D4] focus:ring-[#06B6D4]" />

            <div x-show="query.trim() !== ''" x-cloak
                 class="absolute z-20 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-56 overflow-y-auto">
                <template x-for="p in matches" :key="p.id">
                    <button type="button" @click="addProduct(p)"
                            class="w-full text-left px-3 py-2 text-xs hover:bg-slate-50 flex justify-between gap-3 border-b border-slate-100 last:border-0">
                        <span>
                            <span class="font-bold text-slate-800" x-text="p.designation"></span>
                            <span class="text-slate-500" x-text="p.reference ? ' · ' + p.reference : ''"></span>
                        </span>
                        <span class="text-slate-600 whitespace-nowrap">
                            <span x-text="format(p.cost)"></span> FCFA · stock <span x-text="p.stock"></span>
                        </span>
                    </button>
                </template>
                <div x-show="matches.length === 0" class="px-3 py-2 text-xs text-slate-500">Aucun produit trouvé.</div>
            </div>
        </div>

        <div class="border border-slate-200 rounded-xl overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Produit</th>
                        <th class="px-2 py-2">Qté</th>
                        <th class="px-2 py-2">PU Achat (FCFA)</th>
                        <th class="px-3 py-2 text-right">Sous-total</th>
                        <th class="px-2 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, index) in rows" :key="row.product.id">
                        <tr>
                            <td class="px-3 py-2">
                                <div class="font-bold text-slate-800" x-text="row.product.designation"></div>
                                <div class="text-[11px] text-slate-500">Stock actuel : <span x-text="row.product.stock"></span></div>
                                <input type="hidden" :name="`items[${index}][product_id]`" :value="row.product.id" />
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" min="1" x-model.number="row.quantity" @change="normalize(row)"
                                       :name="`items[${index}][quantity]`" required
                                       class="w-16 border-slate-300 rounded-lg text-xs py-1 px-2" />
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" min="0" x-model.number="row.unit_cost" @change="normalize(row)"
                                       :name="`items[${index}][unit_cost]`" required
                                       class="w-24 border-slate-300 rounded-lg text-xs py-1 px-2" />
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap font-bold text-slate-800" x-text="format(lineTotal(row))"></td>
                            <td class="px-2 py-2 text-right">
                                <button type="button" @click="removeRow(index)" class="text-[#EF4444] hover:underline font-semibold">Retirer</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="rows.length === 0">
                        <td colspan="5" class="px-3 py-5 text-center text-slate-500">
                            Aucun produit ajouté. Utilisez la recherche ci-dessus.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- 3. Remise, paiement & observations (Vert) --}}
<section class="rounded-xl border border-[#D1FAE5] bg-white overflow-hidden shadow-sm">
    <div class="px-4 py-2.5 bg-[#ECFDF5] border-b border-[#D1FAE5] flex items-center gap-2.5">
        <span class="w-6 h-6 rounded-full bg-[#10B981] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="wallet" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#047857]">Paiement, remise &amp; observations</h3>
    </div>

    <div class="p-4 space-y-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="{{ $idPrefix }}discount" class="block text-xs font-bold text-slate-800 mb-1">Remise éventuelle (FCFA)</label>
                <input id="{{ $idPrefix }}discount" name="discount" type="number" min="0"
                       x-model.number="discount" @change="clampDiscount()"
                       class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#10B981] focus:ring-[#10B981]" />
            </div>

            <div>
                <label for="{{ $idPrefix }}payment_method" class="block text-xs font-bold text-slate-800 mb-1">Mode de paiement *</label>
                <select id="{{ $idPrefix }}payment_method" name="payment_method" x-model="paymentMethod" required
                        class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#10B981] focus:ring-[#10B981]">
                    @forelse ($paymentMethods as $pm)
                        <option value="{{ $pm->code }}">{{ $pm->name }}</option>
                    @empty
                        <option value="cash">Espèces</option>
                        <option value="mtn_momo">MTN Mobile Money</option>
                        <option value="moov_money">Moov Money</option>
                        <option value="celtiis">Celtiis</option>
                        <option value="bank_transfer">Virement bancaire</option>
                    @endforelse
                </select>
            </div>

            <div x-show="!['cash'].includes(paymentMethod)" x-cloak>
                <label for="{{ $idPrefix }}transaction_reference" class="block text-xs font-bold text-slate-800 mb-1">Référence de transaction</label>
                <input id="{{ $idPrefix }}transaction_reference" name="transaction_reference" type="text"
                       value="{{ old('transaction_reference') }}"
                       class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3" />
            </div>

            <div>
                <label for="{{ $idPrefix }}amount_paid" class="block text-xs font-bold text-slate-800 mb-1">Montant payé (FCFA) *</label>
                <input id="{{ $idPrefix }}amount_paid" name="amount_paid" type="number" min="0" required
                       x-model.number="amountPaid" @input="paidTouched = true" @change="clampPaid()"
                       class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#10B981] focus:ring-[#10B981]" />
            </div>

            <div x-show="balance > 0" x-cloak class="sm:col-span-2">
                <label for="{{ $idPrefix }}due_date" class="block text-xs font-bold text-slate-800 mb-1">Échéance de règlement (dette fournisseur)</label>
                <input id="{{ $idPrefix }}due_date" name="due_date" type="date" value="{{ old('due_date') }}"
                       class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3" />
            </div>

            <div class="sm:col-span-2">
                <label for="{{ $idPrefix }}notes" class="block text-xs font-bold text-slate-800 mb-1">Observations</label>
                <textarea id="{{ $idPrefix }}notes" name="notes" rows="2"
                          placeholder="Notes de réception, transport, remarques..."
                          class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#10B981] focus:ring-[#10B981]">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-1 text-xs">
            <div class="flex justify-between text-slate-600">
                <span>Sous-total brut</span>
                <span><span x-text="format(grossTotal)"></span> FCFA</span>
            </div>
            <div class="flex justify-between text-slate-600" x-show="discount > 0" x-cloak>
                <span>Remise</span>
                <span>- <span x-text="format(discount)"></span> FCFA</span>
            </div>
            <div class="flex justify-between text-sm font-extrabold text-[#14213D] pt-1 border-t border-slate-200">
                <span>Total net à payer</span>
                <span><span x-text="format(total)"></span> FCFA</span>
            </div>
            <div class="flex justify-between font-bold" :class="balance > 0 ? 'text-[#EF4444]' : 'text-[#10B981]'">
                <span>Reste à payer au fournisseur</span>
                <span><span x-text="format(balance)"></span> FCFA</span>
            </div>
        </div>
    </div>
</section>

@once
    <script>
        function purchaseForm() {
            const products = @json($products);
            const oldItems = @json(old('items', []));

            return {
                products,
                query: '',
                rows: [],
                supplierId: @json((string) old('supplier_id', '')),
                paymentMethod: @json(old('payment_method', 'cash')),
                discount: @json((int) old('discount', 0)),
                amountPaid: @json((int) old('amount_paid', 0)),
                paidTouched: {{ old('amount_paid') !== null ? 'true' : 'false' }},
                submitting: false,

                init() {
                    oldItems.forEach(it => {
                        const p = this.products.find(x => String(x.id) === String(it.product_id));
                        if (p) {
                            this.rows.push({
                                product: p,
                                quantity: Number(it.quantity) || 1,
                                unit_cost: Number(it.unit_cost) || 0,
                            });
                        }
                    });
                    this.amountPaid = Number(this.amountPaid) || 0;
                    this.discount = Number(this.discount) || 0;
                    this.$watch('total', () => this.syncPaid());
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
                        existing.quantity++;
                    } else {
                        this.rows.push({ product: p, quantity: 1, unit_cost: p.cost });
                    }
                    this.query = '';
                },

                removeRow(index) { this.rows.splice(index, 1); },

                lineTotal(row) {
                    return Math.max(0, (Number(row.quantity) || 0) * (Number(row.unit_cost) || 0));
                },

                normalize(row) {
                    row.quantity = Math.max(parseInt(row.quantity) || 1, 1);
                    row.unit_cost = Math.max(Number(row.unit_cost) || 0, 0);
                },

                get grossTotal() { return this.rows.reduce((s, r) => s + this.lineTotal(r), 0); },
                clampDiscount() {
                    this.discount = Math.min(Math.max(parseInt(this.discount) || 0, 0), this.grossTotal);
                },
                get total() {
                    const d = Math.min(Math.max(parseInt(this.discount) || 0, 0), this.grossTotal);
                    return Math.max(0, this.grossTotal - d);
                },
                get balance() { return Math.max(0, this.total - (Number(this.amountPaid) || 0)); },

                syncPaid() {
                    if (!this.paidTouched) {
                        this.amountPaid = this.total;
                    } else {
                        this.clampPaid();
                    }
                },
                clampPaid() {
                    this.amountPaid = Math.min(Math.max(Number(this.amountPaid) || 0, 0), this.total);
                },

                format(value) { return new Intl.NumberFormat('fr-FR').format(value || 0); },
            };
        }
    </script>
@endonce
