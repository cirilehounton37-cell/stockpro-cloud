<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nouveau devis / proforma</h2>
            <a href="{{ route('quotes.index') }}" class="text-sm text-gray-600 hover:underline">← Retour aux devis</a>
        </div>
    </x-slot>

    <div class="py-6" x-data="quoteForm()">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('quotes.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Client (optionnel)</label>
                        <select name="client_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Client de passage</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->name }} {{ $client->phone ? '(' . $client->phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Valable jusqu'au</label>
                        <input type="date" name="valid_until" value="{{ now()->addDays(15)->format('Y-m-d') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#101d35]">Lignes du devis</h3>
                        <button type="button" @click="addLine()" class="px-3 py-1.5 bg-[#101d35] text-white rounded text-xs font-bold">+ Ajouter une ligne</button>
                    </div>
                    <template x-for="(line, idx) in lines" :key="idx">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center p-3 rounded bg-slate-50 border">
                            <div class="md:col-span-5">
                                <select :name="`items[${idx}][product_id]`" x-model="line.product_id" @change="syncPrice(idx)" required class="block w-full rounded-md border-gray-300 text-sm">
                                    <option value="">Choisir produit...</option>
                                    @foreach ($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->designation }} ({{ number_format($p->sale_price, 0, ',', ' ') }} FCFA)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <input type="number" min="1" :name="`items[${idx}][quantity]`" x-model.number="line.quantity" placeholder="Qté" required class="block w-full rounded-md border-gray-300 text-sm text-right">
                            </div>
                            <div class="md:col-span-2">
                                <input type="number" min="0" :name="`items[${idx}][discount]`" x-model.number="line.discount" placeholder="Remise" class="block w-full rounded-md border-gray-300 text-sm text-right">
                            </div>
                            <div class="md:col-span-2 text-right font-semibold text-sm" x-text="lineTotal(line).toLocaleString('fr-FR') + ' F'"></div>
                            <div class="md:col-span-1 text-right">
                                <button type="button" @click="lines.splice(idx, 1)" x-show="lines.length > 1" class="text-red-600 text-xs hover:underline">Suppr.</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Conditions / Notes</label>
                    <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 text-sm" placeholder="Délai de livraison, validité..."></textarea>
                </div>

                <div class="flex items-center justify-between pt-3 border-t">
                    <div class="text-lg font-extrabold text-[#101d35]">Total devis : <span x-text="grandTotal.toLocaleString('fr-FR') + ' FCFA'"></span></div>
                    <button type="submit" class="px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">Enregistrer le devis</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function quoteForm() {
            const products = @json($products);
            return {
                products,
                lines: [{ product_id: '', quantity: 1, discount: 0, price: 0 }],
                addLine() { this.lines.push({ product_id: '', quantity: 1, discount: 0, price: 0 }); },
                syncPrice(idx) {
                    const p = this.products.find(x => String(x.id) === String(this.lines[idx].product_id));
                    this.lines[idx].price = p ? Number(p.sale_price) : 0;
                },
                lineTotal(l) { return Math.max(0, (Number(l.price || 0) * Number(l.quantity || 0)) - Number(l.discount || 0)); },
                get grandTotal() { return this.lines.reduce((s, l) => s + this.lineTotal(l), 0); },
            };
        }
    </script>
</x-app-layout>
