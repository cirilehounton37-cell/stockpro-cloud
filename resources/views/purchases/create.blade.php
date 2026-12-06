<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nouvel achat (réception de marchandise)</h2>
    </x-slot>

    <style>[x-cloak] { display: none !important; }</style>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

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

            <form method="POST" action="{{ route('purchases.store') }}" x-data="purchaseForm()" @submit="submitting = true" class="space-y-4">
                @csrf

                {{-- Fournisseur --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <label for="supplier_id" class="block text-sm font-medium text-gray-700">Fournisseur</label>
                    <select id="supplier_id" name="supplier_id" x-model="supplierId" required
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Choisir un fournisseur</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier['id'] }}">
                                {{ $supplier['name'] }}@if ($supplier['phone']) — {{ $supplier['phone'] }}@endif
                            </option>
                        @endforeach
                    </select>
                    @if (count($suppliers) === 0)
                        <p class="mt-2 text-sm text-red-600">
                            Aucun fournisseur. <a href="{{ route('suppliers.create') }}" class="underline">Créez-en un d'abord.</a>
                        </p>
                    @endif
                </div>

                {{-- Recherche de produit --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-4 relative">
                    <label class="block text-sm font-medium text-gray-700">
                        Ajouter un produit reçu (désignation, référence ou code-barres)
                    </label>
                    <input type="text" x-model="query" autocomplete="off"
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
                                    <span class="text-gray-500" x-text="'· ' + p.reference"></span>
                                </span>
                                <span class="text-gray-600 whitespace-nowrap">
                                    dernier prix d'achat <span x-text="format(p.cost)"></span> FCFA · stock <span x-text="p.stock"></span>
                                </span>
                            </button>
                        </template>
                        <div x-show="matches.length === 0" class="px-3 py-2 text-sm text-gray-500">Aucun produit trouvé.</div>
                    </div>
                </div>

                {{-- Lignes de l'achat --}}
                <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-3 py-2">Produit</th>
                                <th class="px-3 py-2">Quantité reçue</th>
                                <th class="px-3 py-2">Prix d'achat unitaire (FCFA)</th>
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
                                            <span x-text="row.product.reference"></span> · stock actuel : <span x-text="row.product.stock"></span>
                                        </div>
                                        <input type="hidden" :name="`items[${index}][product_id]`" :value="row.product.id">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" min="1" x-model.number="row.quantity" @change="normalize(row)"
                                               :name="`items[${index}][quantity]`" required
                                               class="w-24 border-gray-300 rounded-md text-sm py-1">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" min="0" x-model.number="row.unit_cost" @change="normalize(row)"
                                               :name="`items[${index}][unit_cost]`" required
                                               class="w-32 border-gray-300 rounded-md text-sm py-1">
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap font-medium" x-text="format(lineTotal(row))"></td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" @click="removeRow(index)" class="text-red-600 hover:underline">Retirer</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="rows.length === 0">
                                <td colspan="5" class="px-3 py-6 text-center text-gray-500">
                                    Aucun produit ajouté. Utilisez la recherche ci-dessus.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-gray-500">Le prix d'achat saisi remplace le prix d'achat actuel du produit. Les anciennes ventes gardent leur propre prix d'achat.</p>

                {{-- Paiement et totaux --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-4 grid md:grid-cols-2 gap-6">
                    <div class="space-y-4">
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
                                @endforelse
                            </select>
                        </div>
                        <div x-show="!['cash'].includes(paymentMethod)" x-cloak>
                            <label for="transaction_reference" class="block text-sm font-medium text-gray-700">Référence de transaction</label>
                            <input id="transaction_reference" name="transaction_reference" type="text"
                                   value="{{ old('transaction_reference') }}"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>
                        <div x-show="balance > 0" x-cloak>
                            <label for="due_date" class="block text-sm font-medium text-gray-700">Échéance de règlement (facultatif)</label>
                            <input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>
                        <label class="flex items-start gap-2 text-xs text-gray-700 pt-1 cursor-pointer">
                            <input type="checkbox" name="order_only" value="1" @checked(old('order_only'))
                                   class="mt-0.5 rounded border-gray-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                            <span>Enregistrer comme <strong>Bon de commande</strong> (en attente, sans entrée en stock immédiate)</span>
                        </label>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="amount_paid" class="block text-sm font-medium text-gray-700">Montant payé au fournisseur (FCFA)</label>
                            <input id="amount_paid" name="amount_paid" type="number" min="0" required
                                   x-model.number="amountPaid" @input="paidTouched = true" @change="clampPaid()"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                            <p class="mt-1 text-xs text-gray-500">Mettez 0 si vous prenez la marchandise à crédit.</p>
                        </div>

                        <div class="border-t pt-3 space-y-1 text-sm">
                            <div class="flex justify-between text-lg font-semibold">
                                <span>Total</span><span><span x-text="format(total)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Montant payé</span><span><span x-text="format(amountPaid)"></span> FCFA</span>
                            </div>
                            <div class="flex justify-between font-medium" :class="balance > 0 ? 'text-red-600' : 'text-green-700'">
                                <span>Reste à payer au fournisseur</span><span><span x-text="format(balance)"></span> FCFA</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('purchases.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" :disabled="rows.length === 0 || !supplierId || submitting"
                            class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        Enregistrer l'achat
                    </button>
                </div>
            </form>
        </div>
    </div>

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
                amountPaid: @json(old('amount_paid', 0)),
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

                get total() { return this.rows.reduce((s, r) => s + this.lineTotal(r), 0); },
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
</x-app-layout>