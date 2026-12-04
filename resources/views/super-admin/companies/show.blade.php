<x-super-admin-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#101d35]">{{ $company->name }}</h1>
                <p class="text-xs text-slate-500">Slug : {{ $company->slug }} • Créée le {{ $company->created_at?->format('d/m/Y H:i') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('super-admin.companies.index') }}" class="text-sm text-slate-600 hover:underline">← Retour</a>
                <form method="POST" action="{{ route('super-admin.companies.toggle-status', $company) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold uppercase {{ $company->isActive() ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-[#18bd8b] text-[#101d35] hover:bg-[#42dfad]' }}">
                        {{ $company->isActive() ? 'Suspendre l\'entreprise' : 'Activer l\'entreprise' }}
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-4 text-sm">
            <strong>Confidentialité SaaS :</strong> les produits, ventes, factures, clients et finances privés de cette entreprise sont strictement isolés et ne sont pas visibles depuis l'espace Super Administrateur.
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-2 text-sm">
                <h2 class="font-bold text-[#101d35] mb-3">Informations générales</h2>
                <div><strong>Email :</strong> {{ $company->email ?: '—' }}</div>
                <div><strong>Téléphone :</strong> {{ $company->phone ?: '—' }}</div>
                <div><strong>Adresse :</strong> {{ $company->address ?: '—' }}</div>
                <div><strong>Devise :</strong> {{ $company->currency }}</div>
                <div><strong>Statut :</strong> {{ $company->status }}</div>
                <div><strong>Utilisateurs :</strong> {{ $company->users_count }}</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="font-bold text-[#101d35] mb-3">Abonnement / Offre (prêt SaaS)</h2>
                <form method="POST" action="{{ route('super-admin.companies.update-plan', $company) }}" class="space-y-3 text-sm">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="plan_code" class="block text-xs font-semibold text-slate-600 mb-1">Plan</label>
                        <select id="plan_code" name="plan_code" class="w-full rounded-lg border-slate-300 text-sm">
                            @foreach (['free' => 'Gratuit', 'starter' => 'Starter', 'pro' => 'Pro', 'enterprise' => 'Entreprise'] as $code => $label)
                                <option value="{{ $code }}" @selected($company->plan_code === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="subscription_ends_at" class="block text-xs font-semibold text-slate-600 mb-1">Échéance abonnement</label>
                        <input id="subscription_ends_at" name="subscription_ends_at" type="date"
                               value="{{ $company->subscription_ends_at?->format('Y-m-d') }}"
                               class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-[#101d35] text-white text-xs font-bold uppercase rounded-lg hover:bg-[#172b49]">
                        Mettre à jour le plan
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="font-bold text-[#101d35] mb-2">Accès support exceptionnel</h2>
                <p class="text-xs text-slate-500 mb-3">Toute demande d'intervention support sur cet espace est obligatoirement motivée et journalisée.</p>
                <form method="POST" action="{{ route('super-admin.companies.support-access', $company) }}" class="space-y-3 text-sm">
                    @csrf
                    <textarea name="reason" rows="3" required minlength="10" placeholder="Motif détaillé de l'intervention..."
                              class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                    <button type="submit" class="px-4 py-2 bg-amber-600 text-white text-xs font-bold uppercase rounded-lg hover:bg-amber-700">
                        Journaliser la demande
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
            <h2 class="font-bold text-[#101d35] mb-3">Comptes rattachés</h2>
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-2">Nom</th>
                        <th class="px-4 py-2">Email</th>
                        <th class="px-4 py-2">Dernière connexion</th>
                        <th class="px-4 py-2 text-right">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $u->name }}</td>
                            <td class="px-4 py-2">{{ $u->email }}</td>
                            <td class="px-4 py-2 text-xs text-slate-500">{{ $u->last_login_at?->format('d/m/Y H:i') ?: 'Jamais' }}</td>
                            <td class="px-4 py-2 text-right">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $u->is_active ? 'Actif' : 'Désactivé' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-super-admin-layout>
