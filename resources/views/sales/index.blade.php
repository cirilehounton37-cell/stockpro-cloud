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
                <a href="{{ route('sales.create', ['scan' => 'camera']) }}" class="sp-btn-violet">
                    <x-icon name="scan-barcode" class="w-4 h-4" />
                    <span>Scanner</span>
                </a>
                <a href="{{ route('sales.create') }}" class="sp-btn-primary">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Nouvelle vente</span>
                </a>
            @endcan
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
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
                                <td class="px-4 py-3 text-right whitespace-nowrap">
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
</x-app-layout>