<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-[#101d35]">Journal d'activité de l'entreprise</h1>
                <p class="text-sm text-slate-500">Historique complet des actions sensibles et opérations effectuées dans votre espace.</p>
            </div>
        </div>
    </x-slot>

    <div class="w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <form method="GET" action="{{ route('audit.index') }}"
              class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <div>
                <label for="action" class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
                <input id="action" name="action" type="text" value="{{ request('action') }}"
                       placeholder="ex: sale., auth., settings."
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
            </div>

            <div>
                <label for="user_id" class="block text-xs font-semibold text-slate-600 mb-1">Utilisateur</label>
                <select id="user_id" name="user_id"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                    <option value="">Tous les utilisateurs</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>
                            {{ $u->name }} ({{ $u->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from" class="block text-xs font-semibold text-slate-600 mb-1">Du</label>
                <input id="date_from" name="date_from" type="date" value="{{ request('date_from') }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
            </div>

            <div>
                <label for="date_to" class="block text-xs font-semibold text-slate-600 mb-1">Au</label>
                <input id="date_to" name="date_to" type="date" value="{{ request('date_to') }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2 bg-[#101d35] hover:bg-[#172b49] text-white text-sm font-semibold rounded-lg transition">
                    Filtrer
                </button>
                <a href="{{ route('audit.index') }}"
                   class="px-3 py-2 text-sm font-medium text-slate-600 hover:text-[#101d35] border border-slate-200 rounded-lg">
                    Réinitialiser
                </a>
            </div>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Date & heure</th>
                            <th class="px-4 py-3 font-semibold">Utilisateur</th>
                            <th class="px-4 py-3 font-semibold">Action</th>
                            <th class="px-4 py-3 font-semibold">Description</th>
                            <th class="px-4 py-3 font-semibold">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3 text-xs whitespace-nowrap text-slate-500">
                                    {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-medium text-slate-800">{{ $log->user->name ?? 'Système' }}</div>
                                    @if ($log->user?->email)
                                        <div class="text-xs text-slate-400">{{ $log->user->email }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#101d35]/5 text-[#101d35] border border-[#101d35]/15">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700 min-w-[240px]">{{ $log->description }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $log->ip_address ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                    Aucun événement enregistré pour ces critères.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $logs->links() }}</div>
    </div>
</x-app-layout>
