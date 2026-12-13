@php
    $defaultMethodLabels = [
        'cash'          => 'Espèces',
        'mobile_money'  => 'Mobile Money',
        'mtn_momo'      => 'MTN Mobile Money',
        'moov_money'    => 'Moov Money',
        'celtiis'       => 'Celtiis',
        'bank_transfer' => 'Virement',
        'credit'        => 'Crédit',
    ];
    $methodLabels = array_merge($defaultMethodLabels, $methodLabels ?? []);
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Historique des ventes" subtitle="Factures, paiements et suivi des encaissements" icon="receipt" color="#EC4899">
            @can('sales.create')
                <a href="{{ route('imports.index') }}" class="sp-btn-secondary">
                    <x-icon name="file-spreadsheet" class="w-4 h-4 text-[#10B981]" />
                    <span>Importer Excel</span>
                </a>
                <button type="button"
                        @click="$dispatch('open-drawer', 'sale-create'); $dispatch('open-sale-camera')"
                        class="sp-btn-violet">
                    <x-icon name="scan-barcode" class="w-4 h-4" />
                    <span>Scanner</span>
                </button>
                <button type="button"
                        @click="$dispatch('open-drawer', 'sale-create')"
                        class="sp-btn-primary">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Nouvelle vente</span>
                </button>
            @endcan
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded flex flex-wrap items-center justify-between gap-2">
                    <span>{{ session('success') }}</span>
                    @if (session('created_sale_id'))
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('sales.invoice', session('created_sale_id')) }}" target="_blank"
                               class="px-3 py-1 rounded bg-[#6366F1] text-white text-xs font-bold hover:opacity-90">
                                Facture PDF A4
                            </a>
                            <a href="{{ route('sales.receipt', session('created_sale_id')) }}" target="_blank"
                               class="px-3 py-1 rounded bg-[#14213D] text-white text-xs font-bold hover:opacity-90">
                                Reçu A5
                            </a>
                            <a href="{{ route('sales.show', session('created_sale_id')) }}"
                               class="px-3 py-1 rounded bg-white border border-green-300 text-green-900 text-xs font-bold hover:bg-green-50">
                                Voir détails
                            </a>
                        </div>
                    @endif
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('sales.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 bg-white p-4 rounded shadow-sm">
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
                        <option value="completed" @selected(request('status') == 'completed')>Complétée</option>
                        <option value="cancelled" @selected(request('status') == 'cancelled')>Annulée</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="seller_id" value="Vendeur" />
                    <select id="seller_id" name="seller_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($sellers as $seller)
                            <option value="{{ $seller->id }}" @selected(request('seller_id') == $seller->id)>{{ $seller->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-1 md:col-span-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Filtrer
                    </button>
                    <a href="{{ route('sales.index') }}" class="ml-3 text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">N° Facture</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Vendeur</th>
                            <th class="px-4 py-3 text-right">Total (FCFA)</th>
                            <th class="px-4 py-3 text-right">Reste à payer</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3">Mode de paiement</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($sales as $sale)
                            @php
                                $payment = $sale->payments->first();
                                $methodLabel = $payment
                                    ? ($methodLabels[$payment->method] ?? $payment->method)
                                    : ($sale->balance_due > 0 ? 'Crédit' : '-');
                            @endphp
                            <tr>
                                <td class="px-4 py-3">{{ $sale->invoice_number }}</td>
                                <td class="px-4 py-3">{{ $sale->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $sale->client ? $sale->client->name : '-' }}</td>
                                <td class="px-4 py-3">{{ $sale->seller->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($sale->total_amount, 0, ',', ' ') }}</td>
                                <td class="px-4 py-3 text-right {{ $sale->balance_due > 0 ? 'text-red-600 font-medium' : '' }}">
                                    {{ number_format($sale->balance_due, 0, ',', ' ') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($sale->status === 'completed')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Complétée</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Annulée</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $methodLabel }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    @php
                                        $invoicePayload = [
                                            'id'              => $sale->id,
                                            'invoice_number'  => $sale->invoice_number,
                                            'date'            => $sale->created_at->format('d/m/Y H:i'),
                                            'client_name'     => $sale->client ? $sale->client->name : 'Client comptant',
                                            'seller'          => $sale->seller->name ?? '—',
                                            'status'          => $sale->status,
                                            'payment_method'  => $methodLabel,
                                            'global_discount' => (int) ($sale->global_discount ?? 0),
                                            'total_amount'    => (int) $sale->total_amount,
                                            'amount_paid'     => (int) $sale->amount_paid,
                                            'balance_due'     => (int) $sale->balance_due,
                                            'invoice_url'     => route('sales.invoice', $sale),
                                            'receipt_url'     => route('sales.receipt', $sale),
                                            'show_url'        => route('sales.show', $sale),
                                            'items'           => $sale->items->map(fn ($it) => [
                                                'name'       => $it->product->designation ?? 'Produit supprimé',
                                                'qty'        => (int) $it->quantity,
                                                'unit_price' => (int) $it->unit_price,
                                                'discount'   => (int) ($it->discount ?? 0),
                                                'subtotal'   => (int) $it->subtotal,
                                            ])->values()->all(),
                                        ];
                                    @endphp
                                    <button type="button"
                                            @click="$dispatch('open-sale-invoice', @js($invoicePayload))"
                                            class="inline-flex items-center gap-1 text-[#6366F1] font-semibold hover:underline">
                                        <x-icon name="receipt" class="w-4 h-4" />
                                        <span>Facture</span>
                                    </button>
                                    <a href="{{ route('sales.invoice', $sale) }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-[#10B981] font-semibold hover:underline">
                                        <x-icon name="download" class="w-3.5 h-3.5" />
                                        <span>PDF</span>
                                    </a>
                                    <a href="{{ route('sales.show', $sale) }}" class="inline-flex items-center gap-1 text-[#2563EB] font-semibold hover:underline">
                                        <x-icon name="eye" class="w-4 h-4" />
                                        <span>Voir</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">Aucune vente trouvée.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $sales->links() }}</div>
        </div>
    </div>

    @can('sales.create')
        @php
            $openSaleDrawer = request()->query('open') === 'create'
                || (($errors->any() || session('error')) && old('_drawer') === 'sale_create');
        @endphp
        <x-side-drawer
            name="sale-create"
            title="Nouvelle vente"
            subtitle="Panier multi-produits, scanner et facturation instantanée"
            icon="shopping-cart"
            iconColor="#EC4899"
            maxWidth="w-full md:w-[78vw] lg:w-[48vw] lg:min-w-[580px]"
            :initiallyOpen="$openSaleDrawer"
        >
            <form method="POST" action="{{ route('sales.store') }}"
                  x-data="saleForm({ inDrawer: true })"
                  x-init="init()"
                  x-on:open-sale-camera.window="setScanMode('camera')"
                  x-on:drawer-closed.window="if ($event.detail === 'sale-create') stopCamera()"
                  @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                  class="flex-1 flex flex-col min-h-0">
                @csrf
                <input type="hidden" name="_drawer" value="sale_create" />
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}" />

                <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4 bg-white">
                    @include('sales._form-fields', ['inDrawer' => true])
                </div>

                <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 gap-3">
                    <button type="button" @click="$dispatch('close-drawer', 'sale-create')"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold transition">
                        <x-icon name="x" class="w-4 h-4" />
                        <span>Annuler</span>
                    </button>
                    <button type="submit" :disabled="rows.length === 0 || submitting"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white text-sm font-extrabold shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-show="!submitting" class="inline-flex"><x-icon name="save" class="w-4 h-4" /></span>
                        <span x-text="submitting ? 'Validation...' : 'Valider la vente'"></span>
                    </button>
                </div>
            </form>
        </x-side-drawer>
    @endcan

    @include('sales._invoice-drawer')
</x-app-layout>