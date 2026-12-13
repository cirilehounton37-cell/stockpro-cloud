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

                        {{-- Formulaire de retour partiel / remboursement --}}
                        <form method="POST" action="{{ route('sales.returns.store', $sale) }}" class="mt-6 pt-5 border-t border-gray-200 space-y-3">
                            @csrf
                            <h3 class="text-sm font-bold text-[#101d35]">Enregistrer un retour client partiel / remboursement</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                                @foreach ($sale->items as $item)
                                    @php
                                        $alreadyRet = $sale->returns->flatMap->items->where('sale_item_id', $item->id)->sum('quantity');
                                        $maxRet = max(0, (int) $item->quantity - (int) $alreadyRet);
                                    @endphp
                                    @if ($maxRet > 0)
                                        <div class="flex items-center justify-between gap-2 p-2.5 rounded border border-gray-200 bg-gray-50">
                                            <div>
                                                <div class="font-medium">{{ $item->product->designation ?? 'Produit' }}</div>
                                                <div class="text-xs text-gray-500">Max retournable : {{ $maxRet }}</div>
                                            </div>
                                            <input type="number" name="items[{{ $item->id }}]" min="0" max="{{ $maxRet }}" value="0"
                                                   class="w-20 rounded-md border-gray-300 text-right text-sm">
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end text-sm">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700">Motif du retour</label>
                                    <input type="text" name="reason" required placeholder="Ex. : Article défectueux"
                                           class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700">Mode de remboursement</label>
                                    <select name="refund_method" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        @forelse ($paymentMethods ?? [] as $pm)
                                            <option value="{{ $pm->code }}">{{ $pm->name }}</option>
                                        @empty
                                            <option value="cash">Espèces</option>
                                            <option value="mobile_money">Mobile Money</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700">
                                        <input type="checkbox" name="restock_items" value="1" checked class="rounded border-gray-300 text-[#18bd8b]">
                                        Remettre en stock
                                    </label>
                                    <button type="submit" class="px-4 py-2 bg-[#101d35] hover:bg-[#172b49] text-white text-xs font-bold uppercase rounded-md">
                                        Valider le retour
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                @endcan

                @if ($sale->returns->isNotEmpty())
                    <div class="mt-6 pt-5 border-t border-gray-200">
                        <h3 class="text-sm font-bold text-[#101d35] mb-2">Historique des retours &amp; avoirs</h3>
                        <table class="min-w-full text-xs">
                            <thead class="bg-gray-50 text-gray-600 text-left">
                                <tr>
                                    <th class="px-3 py-2">Réf.</th>
                                    <th class="px-3 py-2">Date</th>
                                    <th class="px-3 py-2">Motif</th>
                                    <th class="px-3 py-2 text-right">Total retour</th>
                                    <th class="px-3 py-2 text-right">Remboursé</th>
                                    <th class="px-3 py-2 text-right">Avoir PDF</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach ($sale->returns as $ret)
                                    <tr>
                                        <td class="px-3 py-2 font-medium">{{ $ret->reference }}</td>
                                        <td class="px-3 py-2">{{ $ret->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="px-3 py-2">{{ $ret->reason }}</td>
                                        <td class="px-3 py-2 text-right">{{ number_format($ret->total_returned, 0, ',', ' ') }} FCFA</td>
                                        <td class="px-3 py-2 text-right font-semibold">{{ number_format($ret->refund_amount, 0, ',', ' ') }} FCFA</td>
                                        <td class="px-3 py-2 text-right">
                                            <a href="{{ route('sales.returns.pdf', $ret) }}" target="_blank" class="text-emerald-700 hover:underline font-semibold">PDF</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>