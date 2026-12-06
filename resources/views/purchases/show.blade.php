@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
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
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Achat {{ $purchase->reference }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('purchases.index') }}" class="text-sm text-gray-600 hover:underline">Retour à l'historique</a>
                @if ($purchase->status === 'ordered')
                    <form method="POST" action="{{ route('purchases.receive', $purchase) }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-[#101d35] text-white text-xs font-bold uppercase rounded-md hover:bg-[#172b49]">
                            Réceptionner la marchandise
                        </button>
                    </form>
                @endif
                @if ($purchase->status === 'received')
                    <a href="{{ route('purchases.receipt', $purchase) }}" target="_blank"
                       class="inline-flex items-center px-4 py-2 bg-[#101d35] text-white text-xs font-bold uppercase rounded-md hover:bg-[#172b49]">
                        Bon de réception PDF
                    </a>
                @endif
                <a href="{{ route('purchases.invoice', $purchase) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-[#18bd8b] text-[#101d35] text-xs font-bold uppercase rounded-md hover:bg-[#42dfad]">
                    Facture d'achat PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto p-6">
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div>
                        <strong>Date :</strong> {{ $purchase->created_at->format('d/m/Y H:i') }}<br>
                        <strong>Fournisseur :</strong> {{ $purchase->supplier->name ?? '—' }}<br>
                        <strong>Acheteur :</strong> {{ $purchase->buyer->name ?? '—' }}
                    </div>
                    <div class="text-right">
                        <strong>Statut :</strong>
                        @if ($purchase->status === 'received')
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Reçu</span>
                        @elseif ($purchase->status === 'ordered')
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800">Bon de commande</span>
                        @else
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Annulé</span>
                        @endif
                    </div>
                </div>

                <table class="min-w-full text-sm mb-4">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2">Produit</th>
                            <th class="px-4 py-2 text-center">Quantité</th>
                            <th class="px-4 py-2 text-right">Prix unitaire (FCFA)</th>
                            <th class="px-4 py-2 text-right">Sous-total (FCFA)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($purchase->items as $item)
                            <tr>
                                <td class="px-4 py-2">{{ $item->product->designation ?? 'Produit supprimé' }}</td>
                                <td class="px-4 py-2 text-center">{{ $item->quantity }}</td>
                                <td class="px-4 py-2 text-right">{{ $fmt($item->unit_cost) }}</td>
                                <td class="px-4 py-2 text-right">{{ $fmt($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="grid grid-cols-2 gap-4 mt-4">
                    <div></div>
                    <div class="text-right space-y-2">
                        <div><strong>Total :</strong> {{ $fmt($purchase->total_amount) }} FCFA</div>
                        <div><strong>Montant payé :</strong> {{ $fmt($purchase->amount_paid) }} FCFA</div>
                        <div class="{{ $purchase->status === 'received' && $purchase->balance_due > 0 ? 'text-red-600' : '' }}">
                            <strong>Reste à payer au fournisseur :</strong> {{ $fmt($purchase->balance_due) }} FCFA
                        </div>
                    </div>
                </div>

                @if ($purchase->status === 'received')
                    <form method="POST" action="{{ route('purchases.cancel', $purchase) }}" class="mt-6"
                          onsubmit="return confirm('Annuler cet achat et retirer les produits du stock ?');">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700">
                            Annuler l'achat
                        </button>
                    </form>
                @endif
            </div>

            {{-- Payer le fournisseur --}}
            @if ($purchase->status === 'received' && $purchase->balance_due > 0)
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-3">Payer le fournisseur</h3>
                    <form method="POST" action="{{ route('purchases.pay', $purchase) }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        @csrf
                        <div>
                            <label for="amount" class="block text-sm font-medium text-gray-700">Montant (FCFA)</label>
                            <input id="amount" name="amount" type="number" min="1" max="{{ (int) $purchase->balance_due }}"
                                   value="{{ old('amount', (int) $purchase->balance_due) }}" required
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>
                        <div>
                            <label for="method" class="block text-sm font-medium text-gray-700">Mode de paiement</label>
                            <select id="method" name="method" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                @forelse ($paymentMethods as $pm)
                                    <option value="{{ $pm->code }}">{{ $pm->name }}</option>
                                @empty
                                    <option value="cash">Espèces</option>
                                    <option value="mtn_momo">MTN Mobile Money</option>
                                    <option value="moov_money">Moov Money</option>
                                    <option value="celtiis">Celtiis</option>
                                    <option value="bank_transfer">Virement</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label for="transaction_reference" class="block text-sm font-medium text-gray-700">Référence (facultatif)</label>
                            <input id="transaction_reference" name="transaction_reference" type="text" value="{{ old('transaction_reference') }}"
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>
                        <div>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Payer
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Paiements effectués --}}
            @if ($purchase->payments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-3">Paiements au fournisseur</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th class="py-2">Date</th>
                                <th class="py-2">Mode</th>
                                <th class="py-2">Référence</th>
                                <th class="py-2 text-right">Montant (FCFA)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($purchase->payments->sortByDesc('paid_at') as $payment)
                                <tr>
                                    <td class="py-2">{{ \Illuminate\Support\Carbon::parse($payment->paid_at)->format('d/m/Y H:i') }}</td>
                                    <td class="py-2">{{ $methodLabels[$payment->method] ?? $payment->method }}</td>
                                    <td class="py-2">{{ $payment->transaction_reference ?: '—' }}</td>
                                    <td class="py-2 text-right">{{ $fmt($payment->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>