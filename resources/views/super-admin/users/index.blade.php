<x-super-admin-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-[#101d35]">Utilisateurs de la plateforme</h1>
    </x-slot>

    <div class="space-y-5">
        <form method="GET" action="{{ route('super-admin.users.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div class="md:col-span-2">
                <label for="q" class="block text-xs font-semibold text-slate-600 mb-1">Recherche (nom ou email)</label>
                <input id="q" name="q" type="text" value="{{ request('q') }}" class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label for="company_id" class="block text-xs font-semibold text-slate-600 mb-1">Entreprise</label>
                <select id="company_id" name="company_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Toutes</option>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-[#101d35] text-white text-sm font-semibold rounded-lg">Filtrer</button>
                <a href="{{ route('super-admin.users.index') }}" class="px-3 py-2 text-sm text-slate-600 hover:underline">Réinitialiser</a>
            </div>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Nom</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Entreprise</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                            <td class="px-4 py-3">{{ $u->email }}</td>
                            <td class="px-4 py-3">{{ $u->company->name ?? 'Plateforme' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $u->isSuperAdmin() ? 'Super Admin' : 'Entreprise' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $u->is_active ? 'Actif' : 'Désactivé' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($u->id !== Auth::id())
                                    <form method="POST" action="{{ route('super-admin.users.toggle-active', $u) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs font-bold {{ $u->is_active ? 'text-red-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $u->is_active ? 'Désactiver' : 'Activer' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Session active</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $users->links() }}</div>
    </div>
</x-super-admin-layout>
