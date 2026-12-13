@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Employés &amp; Utilisateurs" subtitle="Comptes d'accès, postes RH, permissions et performances" icon="users" color="#64748B">
            <a href="{{ route('admin.roles.index') }}" class="sp-btn-secondary">
                <x-icon name="shield-check" class="w-4 h-4 text-[#64748B]" />
                <span>Rôles &amp; Droits</span>
            </a>
            <a href="{{ route('admin.users.create') }}" class="sp-btn-primary">
                <x-icon name="plus-circle" class="w-4 h-4" />
                <span>Nouvel employé</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Employé</th>
                            <th class="px-4 py-3">Contact &amp; Poste</th>
                            <th class="px-4 py-3">Rôle</th>
                            <th class="px-4 py-3 text-right">Ventes réalisées</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($users as $user)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#101d35]">{{ $user->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $user->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div>{{ $user->job_title ?: '—' }} {{ $user->phone ? '· ' . $user->phone : '' }}</div>
                                    @if ($user->hired_at)
                                        <div>Embauché le {{ $user->hired_at->format('d/m/Y') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $user->roles->pluck('name')->join(', ') }}</td>
                                <td class="px-4 py-3 text-right text-xs">
                                    <div class="font-bold text-[#101d35]">{{ $fmt($user->sales_revenue ?? 0) }}</div>
                                    <div class="text-gray-500">{{ $user->sales_count ?? 0 }} vente(s)</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $user->is_active ? 'Actif' : 'Désactivé' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-1 text-[#F97316] font-semibold hover:underline">
                                        <x-icon name="pencil" class="w-3.5 h-3.5" /><span>Modifier</span>
                                    </a>
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                          onsubmit="return confirm('Supprimer cet employé ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 text-[#EF4444] font-semibold hover:underline">
                                            <x-icon name="trash-2" class="w-3.5 h-3.5" /><span>Supprimer</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
