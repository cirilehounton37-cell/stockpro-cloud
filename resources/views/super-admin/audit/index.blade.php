<x-super-admin-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-[#101d35]">Journal d'activité global</h1>
    </x-slot>

    <div class="space-y-5">
        <form method="GET" action="{{ route('super-admin.audit.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label for="company_id" class="block text-xs font-semibold text-slate-600 mb-1">Entreprise</label>
                <select id="company_id" name="company_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Toutes</option>
                    @foreach ($companies as $c)
                        <option value="{{ $c->id }}" @selected(request('company_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="action" class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
                <input id="action" name="action" type="text" value="{{ request('action') }}" placeholder="ex: auth.login, company." class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-[#101d35] text-white text-sm font-semibold rounded-lg">Filtrer</button>
                <a href="{{ route('super-admin.audit.index') }}" class="px-3 py-2 text-sm text-slate-600 hover:underline">Réinitialiser</a>
            </div>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Entreprise</th>
                        <th class="px-4 py-3">Utilisateur</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-xs whitespace-nowrap text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3">{{ $log->company->name ?? 'Plateforme' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->user->email ?? 'Système' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-[#101d35]">{{ $log->action }}</td>
                            <td class="px-4 py-3">{{ $log->description }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $log->ip_address ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Aucun événement trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $logs->links() }}</div>
    </div>
</x-super-admin-layout>
