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
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $client->name }}</h2>
            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('clients.index') }}" class="text-sm text-gray-600 hover:underline">Retour aux clients</a>
                <a href="{{ route('clients.statement', $client) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-[#18bd8b] text-[#101d35] text-xs font-bold uppercase rounded-md hover:bg-[#42dfad]">
                    Relevé client PDF
                </a>
                @can('clients.manage')
                    <a href="{{ route('clients.edit', $client) }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase rounded-md hover:bg-gray-700">
                        Modifier
                    </a>
                @endcan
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

            {{-- Résumé --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-y-1">
                    <div class="text-gray-500 font-semibold">Coordonnées</div>
                    <div>Téléphone : {{ $client->phone ?: '—' }}</div>
                    <div>Email : {{ $client->email ?: '—' }}</div>
                    <div>Adresse : {{ $client->address ?: '—' }}</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Total des achats</div>
                    <div class="mt-1 text-2xl font-semibold">{{ $fmt($totalPurchases) }} FCFA</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Paiements effectués</div>
                    <div class="mt-1 text-2xl font-semibold text-emerald-700">{{ $fmt($totalPaid) }} FCFA</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-sm text-gray-500">Dette (reste à payer)</div>
                    <div class="mt-1 text-2xl font-semibold {{ $debt > 0 ? 'text-red-600' : 'text-green-700' }}">{{ $fmt($debt) }} FCFA</div>
                </div>
            </div>

            {{-- Encaisser un paiement --}}
            @can('clients.collect')
                @if ($debt > 0)
                    <div class="bg-white shadow-sm sm:rounded-lg p-4">
                        <h3 class="font-semibold text-gray-800 mb-3">Encaisser un paiement</h3>
                        <form method="POST" action="{{ route('clients.pay', $client) }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                            @csrf
                            <div>
                                <label for="amount" class="block text-sm font-medium text-gray-700">Montant (FCFA)</label>
                                <input id="amount" name="amount" type="number" min="1" max="{{ $debt }}" value="{{ old('amount', $debt) }}" required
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
                                    Encaisser
                                </button>
                            </div>
                        </form>
                        <p class="mt-2 text-xs text-gray-500">Le montant est déduit des ventes les plus anciennes en premier.</p>
                    </div>
                @endif
            @endcan

            {{-- Ventes avec reste à payer --}}
            @if ($unpaidSales->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-3">Ventes non soldées</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th class="py-2">Facture</th>
                                <th class="py-2">Date</th>
                                <th class="py-2 text-right">Total</th>
                                <th class="py-2 text-right">Reste à payer</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($unpaidSales as $sale)
                                <tr>
                                    <td class="py-2"><a href="{{ route('sales.show', $sale) }}" class="text-blue-600 hover:underline">{{ $sale->invoice_number }}</a></td>
                                    <td class="py-2">{{ $sale->created_at->format('d/m/Y') }}</td>
                                    <td class="py-2 text-right">{{ $fmt($sale->total_amount) }}</td>
                                    <td class="py-2 text-right text-red-600 font-medium">{{ $fmt($sale->balance_due) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Dettes enregistrées hors facture --}}
            @if ($customerDebts->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-3">Autres dettes enregistrées</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th class="py-2">Référence</th>
                                <th class="py-2">Description</th>
                                <th class="py-2">Échéance</th>
                                <th class="py-2 text-right">Montant</th>
                                <th class="py-2 text-right">Reste dû</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($customerDebts as $cd)
                                <tr>
                                    <td class="py-2 font-medium">{{ $cd->reference }}</td>
                                    <td class="py-2">{{ $cd->description ?: '—' }}</td>
                                    <td class="py-2 text-xs">{{ $cd->due_date ? $cd->due_date->format('d/m/Y') : '—' }}</td>
                                    <td class="py-2 text-right">{{ $fmt($cd->amount) }}</td>
                                    <td class="py-2 text-right text-red-600 font-medium">{{ $fmt($cd->balance_due) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Historique des achats --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                <h3 class="font-semibold text-gray-800 mb-3">Historique des achats</h3>
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th class="py-2">Facture</th>
                            <th class="py-2">Date</th>
                            <th class="py-2 text-right">Total</th>
                            <th class="py-2 text-right">Payé</th>
                            <th class="py-2">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($sales as $sale)
                            <tr>
                                <td class="py-2"><a href="{{ route('sales.show', $sale) }}" class="text-blue-600 hover:underline">{{ $sale->invoice_number }}</a></td>
                                <td class="py-2">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-2 text-right">{{ $fmt($sale->total_amount) }}</td>
                                <td class="py-2 text-right">{{ $fmt($sale->amount_paid) }}</td>
                                <td class="py-2">
                                    @if ($sale->status === 'completed')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Complétée</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Annulée</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-gray-500">Aucun achat pour ce client.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-3">{{ $sales->links() }}</div>
            </div>

            {{-- Paiements reçus --}}
            @if ($payments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-3">Derniers paiements reçus</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th class="py-2">Date</th>
                                <th class="py-2">N° Reçu</th>
                                <th class="py-2">Mode</th>
                                <th class="py-2">Référence</th>
                                <th class="py-2 text-right">Montant (FCFA)</th>
                                <th class="py-2 text-right">Document</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="py-2">{{ \Illuminate\Support\Carbon::parse($payment->paid_at)->format('d/m/Y H:i') }}</td>
                                    <td class="py-2 font-mono text-xs">{{ $payment->receipt_number ?: ('PAY-' . $payment->id) }}</td>
                                    <td class="py-2">{{ $methodLabels[$payment->method] ?? $payment->method }}</td>
                                    <td class="py-2">{{ $payment->transaction_reference ?: '—' }}</td>
                                    <td class="py-2 text-right">{{ $fmt($payment->amount) }}</td>
                                    <td class="py-2 text-right">
                                        <a href="{{ route('payments.receipt', $payment) }}" target="_blank" class="text-blue-600 hover:underline">Reçu PDF</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>