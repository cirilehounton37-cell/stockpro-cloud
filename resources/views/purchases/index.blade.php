<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Historique des achats & approvisionnements" subtitle="Réceptions, bons de commande et règlements fournisseurs" icon="truck" color="#F97316">
            <button type="button" @click="$dispatch('open-drawer', 'purchase-create')" class="sp-btn-orange">
                <x-icon name="plus-circle" class="w-4 h-4" />
                <span>Nouvel achat</span>
            </button>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded flex flex-wrap items-center justify-between gap-2">
                    <span>{{ session('success') }}</span>
                    @if (session('created_purchase_id'))
                        <a href="{{ route('purchases.show', session('created_purchase_id')) }}" class="px-3 py-1 rounded bg-[#14213D] text-white text-xs font-bold hover:opacity-90">
                            Voir le bon / facture
                        </a>
                    @endif
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('purchases.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 bg-white p-4 rounded shadow-sm">
                <div>
                    <x-input-label for="date_from" value="Du" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="request('date_from')" />
                </div>
                <div>
                    <x-input-label for="date_to" value="Au" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="request('date_to')" />
                </div>
                <div>
                    <x-input-label for="status" value="Statut" />
                    <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        <option value="received" @selected(request('status') == 'received')>Reçu</option>
                        <option value="cancelled" @selected(request('status') == 'cancelled')>Annulé</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="supplier_id" value="Fournisseur" />
                    <select id="supplier_id" name="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ data_get($supplier, 'id') }}" @selected(request('supplier_id') == data_get($supplier, 'id'))>{{ data_get($supplier, 'name') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-1 md:col-span-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Filtrer
                    </button>
                    <a href="{{ route('purchases.index') }}" class="ml-3 text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Fournisseur</th>
                            <th class="px-4 py-3">Acheteur</th>
                            <th class="px-4 py-3 text-right">Total (FCFA)</th>
                            <th class="px-4 py-3 text-right">Reste à payer</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($purchases as $purchase)
                            <tr>
                                <td class="px-4 py-3">{{ $purchase->reference }}</td>
                                <td class="px-4 py-3">{{ $purchase->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $purchase->supplier->name ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $purchase->buyer->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($purchase->total_amount, 0, ',', ' ') }}</td>
                                <td class="px-4 py-3 text-right {{ $purchase->status === 'received' && $purchase->balance_due > 0 ? 'text-red-600 font-medium' : '' }}">
                                    {{ number_format($purchase->balance_due, 0, ',', ' ') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($purchase->status === 'received')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800">Reçu</span>
                                    @elseif ($purchase->status === 'ordered')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800">Bon de commande</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Annulé</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('purchases.show', $purchase) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                        <x-icon name="eye" class="w-4 h-4" /><span>Voir</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">Aucun achat trouvé.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $purchases->links() }}</div>
        </div>
    </div>

    @php
        $openPurchaseDrawer = request()->query('open') === 'create'
            || (($errors->any() || session('error')) && old('_drawer') === 'purchase_create');
    @endphp
    <x-side-drawer
        name="purchase-create"
        title="Enregistrer un achat"
        subtitle="Réception de stock, remise et règlement fournisseur"
        icon="truck"
        iconColor="#F97316"
        maxWidth="w-full md:w-[76vw] lg:w-[48vw] lg:min-w-[560px]"
        :initiallyOpen="$openPurchaseDrawer"
    >
        <form method="POST" action="{{ route('purchases.store') }}"
              x-data="purchaseForm()"
              @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
              class="flex-1 flex flex-col min-h-0">
            @csrf
            <input type="hidden" name="_drawer" value="purchase_create" />

            <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4 bg-white">
                @include('purchases._form-fields', ['inDrawer' => true])
            </div>

            <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 gap-3">
                <button type="button" @click="$dispatch('close-drawer', 'purchase-create')"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold transition">
                    <x-icon name="x" class="w-4 h-4" />
                    <span>Annuler</span>
                </button>
                <button type="submit" :disabled="rows.length === 0 || !supplierId || submitting"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white text-sm font-extrabold shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-show="!submitting" class="inline-flex"><x-icon name="save" class="w-4 h-4" /></span>
                    <span x-text="submitting ? 'Enregistrement...' : 'Enregistrer l\'achat'"></span>
                </button>
            </div>
        </form>
    </x-side-drawer>
</x-app-layout>