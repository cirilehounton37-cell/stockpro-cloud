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
    $payment = $sale->payments->first();
    $methodLabel = $payment
        ? ($methodLabels[$payment->method] ?? $payment->method)
        : ($sale->balance_due > 0 ? 'Crédit' : '—');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Facture {{ $sale->invoice_number }}</h2>
            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('sales.index') }}" class="text-sm text-gray-600 hover:underline">Retour à l'historique</a>
                <a href="{{ route('sales.receipt', $sale) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-[#101d35] text-white text-xs font-semibold uppercase rounded-md hover:bg-[#172b49]">
                    Reçu A5
                </a>
                <a href="{{ route('sales.invoice', $sale) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-[#18bd8b] text-[#101d35] text-xs font-bold uppercase rounded-md hover:bg-[#42dfad]">
                    Facture PDF A4
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto p-6">
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div>
                        <strong>Date :</strong> {{ $sale->created_at->format('d/m/Y H:i') }}<br>
                        <strong>Client :</strong> {{ $sale->client ? $sale->client->name : '—' }}<br>
                        <strong>Vendeur :</strong> {{ $sale->seller->name ?? '—' }}
                    </div>
                    <div class="text-right">
                        <strong>Statut :</strong>
                        @if ($sale->status === 'completed')
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Complétée</span>
                        @else
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Annulée</span>
                        @endif
                        <br>
                        <strong>Mode de paiement :</strong> {{ $methodLabel }}
                    </div>
                </div>

                <table class="min-w-full text-sm mb-4">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2">Produit</th>
                            <th class="px-4 py-2 text-center">Qté</th>
                            <th class="px-4 py-2 text-right">Prix unité (FCFA)</th>
                            <th class="px-4 py-2 text-right">Remise (FCFA)</th>
                            <th class="px-4 py-2 text-right">Sous-total (FCFA)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($sale->items as $item)
                            <tr>
                                <td class="px-4 py-2">{{ $item->product->designation ?? 'Produit supprimé' }}</td>
                                <td class="px-4 py-2 text-center">{{ $item->quantity }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($item->unit_price, 0, ',', ' ') }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($item->discount, 0, ',', ' ') }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($item->subtotal, 0, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="grid grid-cols-2 gap-4 mt-4">
                    <div></div>
                    <div class="text-right space-y-2">
                        @if ($sale->global_discount > 0)
                            <div><strong>Réduction commerciale :</strong> - {{ number_format($sale->global_discount, 0, ',', ' ') }} FCFA</div>
                        @endif
                        <div><strong>Total :</strong> {{ number_format($sale->total_amount, 0, ',', ' ') }} FCFA</div>
                        <div><strong>Montant payé :</strong> {{ number_format($sale->amount_paid, 0, ',', ' ') }} FCFA</div>
                        @if ($sale->change_due > 0)
                            <div class="text-emerald-700"><strong>Monnaie rendue :</strong> {{ number_format($sale->change_due, 0, ',', ' ') }} FCFA</div>
                        @endif
                        <div class="{{ $sale->balance_due > 0 ? 'text-red-600' : '' }}">
                            <strong>Reste à payer :</strong> {{ number_format($sale->balance_due, 0, ',', ' ') }} FCFA
                        </div>
                        @if ($sale->due_date)
                            <div class="text-xs text-gray-500">Échéance : {{ $sale->due_date->format('d/m/Y') }}</div>
                        @endif
                    </div>
                </div>

                @can('sales.cancel')
                    @if ($sale->status !== 'cancelled')
                        <form method="POST" action="{{ route('sales.cancel', $sale) }}" class="mt-6"
                              onsubmit="return confirm('Annuler cette vente et remettre les produits en stock ?');">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700">
                                Annuler la vente
                            </button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>