@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Employés &amp; Utilisateurs</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.roles.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-xs font-semibold uppercase rounded-md hover:bg-gray-50">
                    Rôles &amp; Droits d'accès
                </a>
                <a href="{{ route('admin.users.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-[#18bd8b] text-[#101d35] text-xs font-bold uppercase rounded-md hover:bg-[#42dfad]">
                    + Nouvel employé
                </a>
            </div>
        </div>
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
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="text-blue-600 hover:underline">Modifier</a>
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                          onsubmit="return confirm('Supprimer cet employé ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ml-3 text-red-600 hover:underline">Supprimer</button>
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
