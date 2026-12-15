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
        <x-module-header title="Dépenses de l'entreprise" subtitle="Frais généraux, justificatifs et impact sur le bénéfice net" icon="wallet" color="#15803D">
            @can('expenses.manage')
                <a href="{{ route('expenses.create') }}" class="sp-btn-primary">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Nouvelle dépense</span>
                </a>
            @endcan
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-[#101d35] flex items-center justify-between flex-wrap gap-3">
                <div>
                    <div class="text-xs text-gray-500 uppercase font-semibold">Total des dépenses (sélection)</div>
                    <div class="text-2xl font-extrabold text-[#101d35]">{{ $fmt($totalFiltered) }} FCFA</div>
                </div>
                <div class="text-xs text-gray-500">{{ $expenses->total() }} écriture(s)</div>
            </div>

            <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 bg-white p-4 rounded-lg shadow-sm items-end">
                <div>
                    <x-input-label for="date_from" value="Du" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="request('date_from')" />
                </div>
                <div>
                    <x-input-label for="date_to" value="Au" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="request('date_to')" />
                </div>
                <div>
                    <x-input-label for="category" value="Catégorie" />
                    <select id="category" name="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Toutes</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="payment_method" value="Mode de paiement" />
                    <select id="payment_method" name="payment_method" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Tous</option>
                        @foreach ($paymentMethods as $pm)
                            <option value="{{ $pm->code }}" @selected(request('payment_method') === $pm->code)>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-3">
                    <button type="submit" class="px-4 py-2 bg-[#101d35] text-white text-xs font-semibold uppercase rounded-md hover:bg-[#172b49]">Filtrer</button>
                    <a href="{{ route('expenses.index') }}" class="text-sm text-gray-600 hover:underline">Réinitialiser</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Catégorie</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Mode</th>
                            <th class="px-4 py-3">Enregistré par</th>
                            <th class="px-4 py-3 text-right">Montant</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($expenses as $expense)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap">{{ $expense->expense_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 font-medium">{{ $expense->category }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $expense->description ?: '—' }}
                                    @if ($expense->reference)
                                        <span class="text-xs text-gray-400">({{ $expense->reference }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $methodLabels[$expense->payment_method] ?? $expense->payment_method }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $expense->user->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-bold text-red-700 whitespace-nowrap">{{ $fmt($expense->amount) }} FCFA</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    @can('expenses.manage')
                                        <a href="{{ route('expenses.edit', $expense) }}" class="inline-flex items-center gap-1 text-[#F97316] font-semibold hover:underline">
                                            <x-icon name="pencil" class="w-3.5 h-3.5" /><span>Modifier</span>
                                        </a>
                                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="inline"
                                              onsubmit="return confirm('Supprimer cette dépense ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 text-[#EF4444] font-semibold hover:underline">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5" /><span>Supprimer</span>
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucune dépense enregistrée sur cette période.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $expenses->links() }}</div>
        </div>
    </div>
</x-app-layout>
