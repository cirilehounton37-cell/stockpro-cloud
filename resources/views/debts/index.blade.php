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
        <x-module-header title="Dettes, Crédits & Remboursements" subtitle="Suivi des créances clients et dettes fournisseurs à échéance" icon="banknote" color="#EF4444">
            <a href="{{ route('reports.index', ['type' => 'debts']) }}" class="sp-btn-indigo">
                <x-icon name="chart-no-axes-combined" class="w-4 h-4" />
                <span>Rapport des dettes</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            {{-- Synthèse --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white rounded-xl shadow-sm p-5 border border-slate-200 border-l-4 border-l-[#EC4899]">
                    <div class="flex items-center justify-between">
                        <div class="text-xs text-slate-500 uppercase font-bold">Créances clients à recouvrer</div>
                        <x-icon name="users" class="w-5 h-5 text-[#EC4899]" />
                    </div>
                    <div class="mt-1 text-3xl font-extrabold text-[#14213D]">{{ $fmt($clientReceivables) }} FCFA</div>
                    <div class="mt-1 text-xs text-slate-500">{{ $unpaidSales->count() }} vente(s) + {{ $customerDebts->count() }} dette(s) enregistrée(s)</div>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-5 border border-slate-200 border-l-4 border-l-[#EAB308]">
                    <div class="flex items-center justify-between">
                        <div class="text-xs text-slate-500 uppercase font-bold">Dettes fournisseurs à payer</div>
                        <x-icon name="factory" class="w-5 h-5 text-[#EAB308]" />
                    </div>
                    <div class="mt-1 text-3xl font-extrabold text-[#D97706]">{{ $fmt($supplierPayables) }} FCFA</div>
                    <div class="mt-1 text-xs text-slate-500">{{ $unpaidPurchases->count() }} approvisionnement(s) à solder</div>
                </div>
            </div>

            {{-- Enregistrer une dette client --}}
            @can('clients.collect')
                <div class="bg-white rounded-lg shadow-sm p-5">
                    <h3 class="font-semibold text-[#101d35] mb-3">Enregistrer une dette client</h3>
                    <form method="POST" action="{{ route('debts.client.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                        @csrf
                        <div class="sm:col-span-2">
                            <x-input-label for="debt_client_id" value="Client *" />
                            <select id="debt_client_id" name="client_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                <option value="">Choisir un client</option>
                                @foreach ($clients as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}@if ($c->phone) — {{ $c->phone }}@endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="debt_amount" value="Montant (FCFA) *" />
                            <x-text-input id="debt_amount" name="amount" type="number" min="1" class="mt-1 block w-full" required />
                        </div>
                        <div>
                            <x-input-label for="debt_due_date" value="Échéance" />
                            <x-text-input id="debt_due_date" name="due_date" type="date" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <button type="submit" class="w-full px-4 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-xs uppercase rounded-md">
                                Enregistrer
                            </button>
                        </div>
                        <div class="md:col-span-5">
                            <x-input-label for="debt_description" value="Motif / Description (facultatif)" />
                            <x-text-input id="debt_description" name="description" type="text" class="mt-1 block w-full" placeholder="Ex: Solde ouverture de compte, avance marchandise..." />
                        </div>
                    </form>
                </div>
            @endcan

            {{-- Créances clients (ventes + dettes manuelles) --}}
            <div class="bg-white rounded-lg shadow-sm overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-800">Créances clients en cours &amp; échéances</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Échéance</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Payé</th>
                            <th class="px-4 py-3 text-right">Reste dû</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($unpaidSales as $sale)
                            @php $overdue = $sale->due_date && $sale->due_date->isPast(); @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-blue-600 hover:underline">{{ $sale->invoice_number }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $sale->client->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs {{ $overdue ? 'text-red-600 font-bold' : 'text-gray-600' }}">
                                    {{ $sale->due_date ? $sale->due_date->format('d/m/Y') : 'Non définie' }}
                                    @if ($overdue) (En retard) @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $fmt($sale->total_amount) }} FCFA</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($sale->amount_paid) }} FCFA</td>
                                <td class="px-4 py-3 text-right font-bold text-red-600">{{ $fmt($sale->balance_due) }} FCFA</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($sale->client)
                                        <a href="{{ route('clients.show', $sale->client) }}" class="text-emerald-700 font-semibold hover:underline">Encaisser</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        @foreach ($customerDebts as $d)
                            @php $overdue = $d->due_date && $d->due_date->isPast(); @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $d->reference }} <span class="text-xs text-gray-500">(Dette)</span></td>
                                <td class="px-4 py-3">{{ $d->client->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs {{ $overdue ? 'text-red-600 font-bold' : 'text-gray-600' }}">
                                    {{ $d->due_date ? $d->due_date->format('d/m/Y') : 'Non définie' }}
                                    @if ($overdue) (En retard) @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $fmt($d->amount) }} FCFA</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($d->amount_paid) }} FCFA</td>
                                <td class="px-4 py-3 text-right font-bold text-red-600">{{ $fmt($d->balance_due) }} FCFA</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($d->client)
                                        <a href="{{ route('clients.show', $d->client) }}" class="text-emerald-700 font-semibold hover:underline">Encaisser</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        @if ($unpaidSales->isEmpty() && $customerDebts->isEmpty())
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Aucune créance client en cours.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Dettes fournisseurs --}}
            @can('purchases.manage')
                <div class="bg-white rounded-lg shadow-sm overflow-x-auto">
                    <div class="px-4 py-3 border-b font-semibold text-gray-800">Dettes fournisseurs en cours</div>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-3">Référence achat</th>
                                <th class="px-4 py-3">Fournisseur</th>
                                <th class="px-4 py-3">Échéance</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-right">Payé</th>
                                <th class="px-4 py-3 text-right">Reste à payer</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($unpaidPurchases as $p)
                                @php $overdue = $p->due_date && $p->due_date->isPast(); @endphp
                                <tr>
                                    <td class="px-4 py-3 font-medium">
                                        <a href="{{ route('purchases.show', $p) }}" class="text-blue-600 hover:underline">{{ $p->reference }}</a>
                                    </td>
                                    <td class="px-4 py-3">{{ $p->supplier->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-xs {{ $overdue ? 'text-red-600 font-bold' : 'text-gray-600' }}">
                                        {{ $p->due_date ? $p->due_date->format('d/m/Y') : 'Non définie' }}
                                        @if ($overdue) (En retard) @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">{{ $fmt($p->total_amount) }} FCFA</td>
                                    <td class="px-4 py-3 text-right">{{ $fmt($p->amount_paid) }} FCFA</td>
                                    <td class="px-4 py-3 text-right font-bold text-amber-700">{{ $fmt($p->balance_due) }} FCFA</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('purchases.show', $p) }}" class="text-blue-600 font-semibold hover:underline">Payer</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Aucune dette fournisseur en cours.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcan

            {{-- Historique des remboursements et reçus --}}
            <div class="bg-white rounded-lg shadow-sm overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-800">Historique des paiements &amp; remboursements</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">N° Reçu</th>
                            <th class="px-4 py-3">Opération</th>
                            <th class="px-4 py-3">Mode</th>
                            <th class="px-4 py-3 text-right">Montant</th>
                            <th class="px-4 py-3 text-right">Document</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($recentPayments as $pay)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $pay->paid_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $pay->receipt_number ?: ('PAY-' . $pay->id) }}</td>
                                <td class="px-4 py-3">
                                    @if ($pay->payable_type === \App\Models\Sale::class)
                                        Vente {{ $pay->payable?->invoice_number ?? '' }}
                                    @elseif ($pay->payable_type === \App\Models\CustomerDebt::class)
                                        Dette client {{ $pay->payable?->reference ?? '' }}
                                    @elseif ($pay->payable_type === \App\Models\Purchase::class)
                                        Achat {{ $pay->payable?->reference ?? '' }}
                                    @else
                                        Paiement
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $methodLabels[$pay->method] ?? $pay->method }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $fmt($pay->amount) }} FCFA</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('payments.receipt', $pay) }}" target="_blank" class="text-[#101d35] font-semibold hover:text-[#18bd8b] hover:underline">
                                        Reçu PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Aucun paiement enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
