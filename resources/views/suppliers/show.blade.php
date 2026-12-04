@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $defaultMethodLabels = [
        'cash'          => 'Espèces',
        'mobile_money'  => 'Mobile Money',
        'mtn_momo'      => 'MTN Mobile Money',
        'moov_money'    => 'Moov Money',
        'celtiis'       => 'Celtiis',
        'bank_transfer' => 'Virement',
    ];
    $methodLabels = array_merge($defaultMethodLabels, $methodLabels ?? []);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $supplier->name }}</h2>
                @if ($supplier->company_name)
                    <p class="text-xs text-gray-500">{{ $supplier->company_name }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('suppliers.index') }}" class="text-sm text-gray-600 hover:underline">← Retour aux fournisseurs</a>
                <a href="{{ route('suppliers.statement', $supplier) }}" target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-[#18bd8b] text-[#101d35] text-xs font-bold uppercase rounded-md hover:bg-[#42dfad]">
                    Relevé fournisseur PDF
                </a>
                <a href="{{ route('suppliers.edit', $supplier) }}"
                   class="inline-flex items-center px-4 py-2 bg-[#101d35] text-white text-xs font-semibold uppercase rounded-md hover:bg-[#172b49]">
                    Modifier
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm rounded-lg p-4 text-sm space-y-1">
                    <div class="text-gray-500 font-semibold">Coordonnées</div>
                    <div>Entreprise : {{ $supplier->company_name ?: '—' }}</div>
                    <div>Téléphone : {{ $supplier->phone ?: '—' }}</div>
                    <div>Email : {{ $supplier->email ?: '—' }}</div>
                    <div>Adresse : {{ $supplier->address ?: '—' }}</div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500 uppercase">Total des achats</div>
                    <div class="mt-1 text-2xl font-bold text-[#101d35]">{{ $fmt($totalPurchases) }} FCFA</div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500 uppercase">Déjà payé</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $fmt($totalPaid) }} FCFA</div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500 uppercase">Reste à payer</div>
                    <div class="mt-1 text-2xl font-bold {{ $balanceDue > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $fmt($balanceDue) }} FCFA</div>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-800">Historique des approvisionnements</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Payé</th>
                            <th class="px-4 py-3 text-right">Reste à payer</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($purchases as $purchase)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $purchase->reference }}</td>
                                <td class="px-4 py-3">{{ $purchase->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($purchase->total_amount) }} FCFA</td>
                                <td class="px-4 py-3 text-right">{{ $fmt($purchase->amount_paid) }} FCFA</td>
                                <td class="px-4 py-3 text-right {{ $purchase->balance_due > 0 ? 'text-red-600 font-semibold' : '' }}">
                                    {{ $fmt($purchase->balance_due) }} FCFA
                                </td>
                                <td class="px-4 py-3">{{ $purchase->status === 'received' ? 'Reçu' : 'Annulé' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('purchases.show', $purchase) }}" class="text-blue-600 hover:underline">Voir / Payer</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucun achat enregistré pour ce fournisseur.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $purchases->links() }}</div>

            @if ($payments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <div class="px-4 py-3 border-b font-semibold text-gray-800">Derniers paiements effectués</div>
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2">Date</th>
                                <th class="px-4 py-2">Mode</th>
                                <th class="px-4 py-2">Référence</th>
                                <th class="px-4 py-2 text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($payments as $p)
                                <tr>
                                    <td class="px-4 py-2">{{ $p->paid_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-2">{{ $methodLabels[$p->method] ?? $p->method }}</td>
                                    <td class="px-4 py-2">{{ $p->transaction_reference ?: '—' }}</td>
                                    <td class="px-4 py-2 text-right font-medium">{{ $fmt($p->amount) }} FCFA</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
