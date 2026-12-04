<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inventaire : corriger le stock</h2>
            <a href="{{ route('stock.index') }}" class="text-sm text-gray-600 hover:underline">Retour aux mouvements</a>
        </div>
    </x-slot>

    <style>[x-cloak] { display: none !important; }</style>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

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

            <form method="POST" action="{{ route('stock.adjust.store') }}" x-data="adjustForm()" @submit="submitting = true"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf

                <p class="text-sm text-gray-600">
                    Comptez le produit sur l'étagère, puis saisissez la quantité réelle. Le stock sera corrigé et la correction sera conservée dans l'historique.
                </p>

                {{-- Recherche de produit --}}
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700">Produit (désignation, référence ou code-barres)</label>
                    <input type="text" x-model="query" autocomplete="off" @keydown.escape="query = ''"
                           @keydown.enter.prevent="selectFirst()"
                           placeholder="Tapez pour rechercher..."
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">

                    <div x-show="query.trim() !== ''" x-cloak
                         class="absolute z-10 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-md shadow-lg max-h-64 overflow-y-auto">
                        <template x-for="p in matches" :key="p.id">
                            <button type="button" @click="select(p)"
                                    class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 flex justify-between gap-4">
                                <span>
                                    <span class="font-medium" x-text="p.designation"></span>
                                    <span class="text-gray-500" x-text="'· ' + p.reference"></span>
                                </span>
                                <span class="text-gray-600 whitespace-nowrap">stock <span x-text="p.stock"></span></span>
                            </button>
                        </template>
                        <div x-show="matches.length === 0" class="px-3 py-2 text-sm text-gray-500">Aucun produit trouvé.</div>
                    </div>
                </div>

                {{-- Produit choisi --}}
                <div x-show="selected" x-cloak class="border rounded-md p-3 bg-gray-50 text-sm">
                    <div class="font-medium" x-text="selected ? selected.designation : ''"></div>
                    <div class="text-gray-600">
                        Stock actuel dans le logiciel :
                        <span class="font-semibold" x-text="selected ? selected.stock : ''"></span>
                        <span x-text="selected ? selected.unit : ''"></span>
                    </div>
                    <input type="hidden" name="product_id" :value="selected ? selected.id : ''">
                </div>

                {{-- Quantité réelle --}}
                <div x-show="selected" x-cloak>
                    <label for="new_quantity" class="block text-sm font-medium text-gray-700">Quantité réelle comptée</label>
                    <input id="new_quantity" name="new_quantity" type="number" min="0" x-model.number="newQuantity" required
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                    <p class="mt-1 text-sm" x-show="diff !== null && diff !== 0" x-cloak
                       :class="diff > 0 ? 'text-green-700' : 'text-red-600'">
                        Correction : <span x-text="(diff > 0 ? '+' : '') + diff"></span>
                    </p>
                    <p class="mt-1 text-sm text-gray-500" x-show="diff === 0" x-cloak>Identique au stock actuel : rien à corriger.</p>
                </div>

                {{-- Motif --}}
                <div x-show="selected" x-cloak>
                    <label for="reason" class="block text-sm font-medium text-gray-700">Motif de la correction (obligatoire)</label>
                    <input id="reason" name="reason" type="text" list="reasons" x-model="reason" maxlength="255" required
                           placeholder="Ex. : Inventaire physique"
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                    <datalist id="reasons">
                        <option value="Inventaire physique"></option>
                        <option value="Casse"></option>
                        <option value="Perte ou vol"></option>
                        <option value="Produit périmé"></option>
                        <option value="Erreur de saisie"></option>
                    </datalist>
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <button type="submit" :disabled="!selected || diff === null || diff === 0 || !reason.trim() || submitting"
                            class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        Enregistrer la correction
                    </button>
                    <a href="{{ route('stock.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function adjustForm() {
            const products = @json($products);
            const oldProductId = @json(old('product_id'));
            const oldQuantity = @json(old('new_quantity', ''));

            return {
                products,
                query: '',
                selected: null,
                newQuantity: '',
                reason: @json(old('reason', '')),
                submitting: false,

                init() {
                    if (oldProductId) {
                        const p = this.products.find(x => String(x.id) === String(oldProductId));
                        if (p) {
                            this.selected = p;
                            this.newQuantity = oldQuantity === '' ? p.stock : Number(oldQuantity);
                        }
                    }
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

                select(p) {
                    this.selected = p;
                    this.newQuantity = p.stock;
                    this.query = '';
                },

                selectFirst() {
                    const q = this.query.trim().toLowerCase();
                    const exact = this.products.find(p =>
                        (p.barcode || '').toLowerCase() === q || (p.reference || '').toLowerCase() === q
                    );
                    const p = exact || this.matches[0];
                    if (p) this.select(p);
                },

                get diff() {
                    if (!this.selected || this.newQuantity === '' || this.newQuantity === null) return null;
                    return Number(this.newQuantity) - this.selected.stock;
                },
            };
        }
    </script>
</x-app-layout>