<x-super-admin-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-[#101d35]">Entreprises inscrites</h1>
    </x-slot>

    <div class="space-y-5">
        <form method="GET" action="{{ route('super-admin.companies.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div class="md:col-span-2">
                <label for="q" class="block text-xs font-semibold text-slate-600 mb-1">Recherche (nom, email, téléphone)</label>
                <input id="q" name="q" type="text" value="{{ request('q') }}" class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label for="status" class="block text-xs font-semibold text-slate-600 mb-1">Statut</label>
                <select id="status" name="status" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Tous</option>
                    <option value="active" @selected(request('status') === 'active')>Actif</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspendu</option>
                    <option value="archived" @selected(request('status') === 'archived')>Archivé</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-[#101d35] text-white text-sm font-semibold rounded-lg hover:bg-[#172b49]">Filtrer</button>
                <a href="{{ route('super-admin.companies.index') }}" class="px-3 py-2 text-sm text-slate-600 hover:underline">Réinitialiser</a>
            </div>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Entreprise</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Plan</th>
                        <th class="px-4 py-3 text-center">Utilisateurs</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3">Inscrite le</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($companies as $company)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-[#101d35]">{{ $company->name }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>{{ $company->email ?: '—' }}</div>
                                <div>{{ $company->phone ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 uppercase text-xs font-bold">{{ $company->plan_code }}</td>
                            <td class="px-4 py-3 text-center">{{ $company->users_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $company->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $company->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $company->created_at?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                <a href="{{ route('super-admin.companies.show', $company) }}" class="text-[#101d35] font-semibold hover:text-[#18bd8b]">Détails</a>
                                <form method="POST" action="{{ route('super-admin.companies.toggle-status', $company) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold {{ $company->isActive() ? 'text-red-600' : 'text-emerald-600' }} hover:underline">
                                        {{ $company->isActive() ? 'Suspendre' : 'Activer' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Aucune entreprise trouvée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $companies->links() }}</div>
    </div>
</x-super-admin-layout>
