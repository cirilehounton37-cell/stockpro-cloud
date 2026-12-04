<x-super-admin-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-[#101d35]">Tableau de bord plateforme</h1>
            <span class="text-xs px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold">Isolation stricte active</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase">Entreprises inscrites</div>
                <div class="mt-2 text-3xl font-extrabold text-[#101d35]">{{ $totalCompanies }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ $activeCompanies }} actives • {{ $suspendedCompanies }} suspendues</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase">Comptes utilisateurs</div>
                <div class="mt-2 text-3xl font-extrabold text-[#101d35]">{{ $totalUsers }}</div>
                <div class="mt-1 text-xs text-slate-500">Employés et gérants d'entreprise</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase">Produits hébergés</div>
                <div class="mt-2 text-3xl font-extrabold text-[#18bd8b]">{{ $totalProducts }}</div>
                <div class="mt-1 text-xs text-slate-500">Total anonymisé multi-entreprises</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase">Ventes validées</div>
                <div class="mt-2 text-3xl font-extrabold text-[#101d35]">{{ $totalCompletedSales }}</div>
                <div class="mt-1 text-xs text-slate-500">Volume agrégé plateforme</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-[#101d35]">Dernières entreprises inscrites</h2>
                    <a href="{{ route('super-admin.companies.index') }}" class="text-xs font-semibold text-[#18bd8b] hover:underline">Voir tout →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-slate-500 border-b">
                            <tr>
                                <th class="py-2">Entreprise</th>
                                <th class="py-2">Plan</th>
                                <th class="py-2 text-center">Utilisateurs</th>
                                <th class="py-2 text-right">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($recentCompanies as $c)
                                <tr>
                                    <td class="py-2.5 font-medium">
                                        <a href="{{ route('super-admin.companies.show', $c) }}" class="text-[#101d35] hover:text-[#18bd8b]">{{ $c->name }}</a>
                                    </td>
                                    <td class="py-2.5 uppercase text-xs font-semibold text-slate-600">{{ $c->plan_code }}</td>
                                    <td class="py-2.5 text-center">{{ $c->users_count }}</td>
                                    <td class="py-2.5 text-right">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $c->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $c->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-4 text-center text-slate-500">Aucune entreprise inscrite.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-[#101d35]">Activité récente de la plateforme</h2>
                    <a href="{{ route('super-admin.audit.index') }}" class="text-xs font-semibold text-[#18bd8b] hover:underline">Journal complet →</a>
                </div>
                <div class="space-y-3 text-sm">
                    @forelse ($recentLogs as $log)
                        <div class="flex items-start justify-between gap-3 pb-2.5 border-b last:border-b-0">
                            <div>
                                <div class="font-medium text-slate-800">{{ $log->description }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $log->action }} • {{ $log->company->name ?? 'Plateforme' }} • {{ $log->user->email ?? 'Système' }}
                                </div>
                            </div>
                            <span class="text-xs text-slate-400 whitespace-nowrap">{{ $log->created_at?->format('d/m H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-slate-500 text-center py-4">Aucune activité enregistrée.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-super-admin-layout>
