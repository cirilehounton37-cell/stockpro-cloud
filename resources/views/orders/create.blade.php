<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nouvelle commande client</h2>
            <a href="{{ route('orders.index') }}" class="text-sm text-gray-600 hover:underline">← Retour</a>
        </div>
    </x-slot>

    <div class="py-6" x-data="orderForm()">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('orders.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Client *</label>
                        <select name="client_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Choisir un client...</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date de livraison prévue</label>
                        <input type="date" name="delivery_date" value="{{ now()->addDays(2)->format('Y-m-d') }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Acompte reçu (FCFA)</label>
                        <input type="number" name="advance_paid" min="0" value="0" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#101d35]">Articles commandés</h3>
                        <button type="button" @click="addLine()" class="px-3 py-1.5 bg-[#101d35] text-white rounded text-xs font-bold">+ Ligne</button>
                    </div>
                    <template x-for="(line, idx) in lines" :key="idx">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center p-3 rounded bg-slate-50 border">
                            <div class="md:col-span-7">
                                <select :name="`items[${idx}][product_id]`" x-model="line.product_id" @change="syncPrice(idx)" required class="block w-full rounded-md border-gray-300 text-sm">
                                    <option value="">Choisir produit...</option>
                                    @foreach ($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->designation }} ({{ number_format($p->sale_price, 0, ',', ' ') }} F)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <input type="number" min="1" :name="`items[${idx}][quantity]`" x-model.number="line.quantity" required class="block w-full rounded-md border-gray-300 text-sm text-right">
                            </div>
                            <div class="md:col-span-2 text-right font-semibold text-sm" x-text="(Number(line.price || 0) * Number(line.quantity || 0)).toLocaleString('fr-FR') + ' F'"></div>
                            <div class="md:col-span-1 text-right">
                                <button type="button" @click="lines.splice(idx, 1)" x-show="lines.length > 1" class="text-red-600 text-xs">Suppr.</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-between pt-3 border-t">
                    <div class="text-lg font-extrabold text-[#101d35]">Total commande : <span x-text="grandTotal.toLocaleString('fr-FR') + ' FCFA'"></span></div>
                    <button type="submit" class="px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">Enregistrer la commande</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function orderForm() {
            const products = @json($products);
            return {
                products,
                lines: [{ product_id: '', quantity: 1, price: 0 }],
                addLine() { this.lines.push({ product_id: '', quantity: 1, price: 0 }); },
                syncPrice(idx) {
                    const p = this.products.find(x => String(x.id) === String(this.lines[idx].product_id));
                    this.lines[idx].price = p ? Number(p.sale_price) : 0;
                },
                get grandTotal() { return this.lines.reduce((s, l) => s + (Number(l.price || 0) * Number(l.quantity || 0)), 0); },
            };
        }
    </script>
</x-app-layout>
