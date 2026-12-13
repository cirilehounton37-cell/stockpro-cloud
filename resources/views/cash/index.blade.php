@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ouverture &amp; Fermeture de caisse</h2>
            <a href="{{ route('sales.create') }}"
               class="inline-flex items-center px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                + Nouvelle vente
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            @if ($activeSession)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 border-l-4 border-[#18bd8b] space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Caisse ouverte</span>
                            <h3 class="text-lg font-bold text-[#101d35] mt-1">
                                {{ $activeSession->reference }} — Ouverte par {{ $activeSession->opener->name ?? '—' }}
                                le {{ $activeSession->opened_at->format('d/m/Y à H:i') }}
                            </h3>
                        </div>
                        <a href="{{ route('cash.show', $activeSession) }}"
                           class="px-4 py-2 rounded-md bg-[#101d35] text-white text-xs font-bold uppercase hover:bg-[#172b49]">
                            Détails &amp; Clôturer la caisse
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-xs text-slate-500">Fond de caisse initial</div>
                            <div class="text-lg font-bold text-[#101d35]">{{ $fmt($activeSession->opening_amount) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-xs text-slate-500">Encaissements espèces</div>
                            <div class="text-lg font-bold text-emerald-700">{{ $fmt($activeSummary['cash_in']) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-xs text-slate-500">Mobile Money / Virement</div>
                            <div class="text-lg font-bold text-blue-700">{{ $fmt($activeSummary['other_in']) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                            <div class="text-xs text-emerald-700">Espèces théoriques attendues</div>
                            <div class="text-lg font-extrabold text-[#101d35]">{{ $fmt($activeSummary['expected_cash_amount']) }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('cash.close', $activeSession) }}"
                          class="pt-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Montant espèces compté en caisse (FCFA)</label>
                            <input type="number" name="closing_counted_amount" min="0"
                                   value="{{ old('closing_counted_amount', $activeSummary['expected_cash_amount']) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Observation / Justification si écart</label>
                            <input type="text" name="discrepancy_note" value="{{ old('discrepancy_note') }}"
                                   placeholder="Obligatoire en cas d'écart de caisse"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <button type="submit"
                                    class="w-full px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-md font-bold text-xs uppercase tracking-widest">
                                Fermer la caisse (Clôture Z)
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('cash.open') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    @csrf
                    <h3 class="text-base font-bold text-[#101d35]">Ouvrir une nouvelle journée / session de caisse</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Fond de caisse initial (FCFA)</label>
                            <input type="number" name="opening_amount" min="0" value="{{ old('opening_amount', 0) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Notes d'ouverture (optionnel)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Ex. : Caisse principale matin"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <button type="submit"
                                    class="w-full px-4 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                                Ouvrir la caisse
                            </button>
                        </div>
                    </div>
                </form>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 border-b border-gray-100 font-bold text-sm text-[#101d35]">Historique des sessions de caisse</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3">Ouverture</th>
                            <th class="px-4 py-3 text-right">Fond initial</th>
                            <th class="px-4 py-3 text-right">Espèces attendues</th>
                            <th class="px-4 py-3 text-right">Compté</th>
                            <th class="px-4 py-3 text-right">Écart</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($sessions as $session)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-[#101d35]">{{ $session->reference }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $session->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $session->status === 'open' ? 'Ouverte' : 'Clôturée' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    {{ $session->opened_at->format('d/m/Y H:i') }} · {{ $session->opener->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">{{ $fmt($session->opening_amount) }}</td>
                                <td class="px-4 py-3 text-right">{{ $session->status === 'closed' ? $fmt($session->expected_cash_amount) : 'En cours' }}</td>
                                <td class="px-4 py-3 text-right">{{ $session->closing_counted_amount !== null ? $fmt($session->closing_counted_amount) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-semibold {{ ($session->discrepancy_amount ?? 0) < 0 ? 'text-red-600' : (($session->discrepancy_amount ?? 0) > 0 ? 'text-amber-600' : 'text-emerald-700') }}">
                                    @if ($session->discrepancy_amount !== null)
                                        {{ $session->discrepancy_amount > 0 ? '+' : '' }}{{ $fmt($session->discrepancy_amount) }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('cash.show', $session) }}" class="text-blue-600 hover:underline">Voir</a>
                                    <a href="{{ route('cash.pdf', $session) }}" target="_blank" class="text-emerald-700 hover:underline">PDF Z</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">Aucune session de caisse enregistrée.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $sessions->links() }}</div>
        </div>
    </div>
</x-app-layout>
