@php
    $has = fn (string $role, string $permission) => isset($roles[$role]) && $roles[$role]->permissions->contains('name', $permission);
    $roleNames = $roles->keys()->all();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Rôles &amp; Droits d'accès personnalisés" subtitle="Matrice de permissions par rôle et création de rôles sur mesure" icon="shield-check" color="#64748B">
            <a href="{{ route('admin.users.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Employés</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-4">
                <div class="text-sm text-gray-600">
                    Cochez les permissions par rôle ou créez un nouveau rôle sur mesure. Vous pouvez aussi attribuer des exceptions par employé dans sa fiche.
                </div>
                <form method="POST" action="{{ route('admin.roles.store') }}" class="flex items-center gap-2">
                    @csrf
                    <input type="text" name="name" required placeholder="Ex. : caissier_soir"
                           class="rounded-md border-gray-300 text-sm">
                    <button type="submit" class="px-3 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md text-xs font-bold uppercase whitespace-nowrap">
                        + Rôle personnalisé
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.roles.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-4 py-3 text-left">Action</th>
                                <th class="px-4 py-3 text-center">Administrateur</th>
                                @foreach ($roleNames as $rName)
                                    <th class="px-4 py-3 text-center">{{ ucfirst(str_replace('_', ' ', $rName)) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        @foreach ($groups as $groupName => $permissions)
                            <tbody class="divide-y border-t">
                                <tr class="bg-gray-100">
                                    <td colspan="{{ 2 + count($roleNames) }}" class="px-4 py-2 font-semibold text-gray-700">{{ $groupName }}</td>
                                </tr>
                                @foreach ($permissions as $permission => $label)
                                    <tr>
                                        <td class="px-4 py-2">{{ $label }}</td>
                                        <td class="px-4 py-2 text-center">
                                            <input type="checkbox" checked disabled class="rounded border-gray-300 text-gray-400">
                                        </td>
                                        @foreach ($roleNames as $role)
                                            <td class="px-4 py-2 text-center">
                                                <input type="checkbox"
                                                       name="permissions[{{ $role }}][]"
                                                       value="{{ $permission }}"
                                                       @checked($has($role, $permission))
                                                       class="rounded border-gray-300 text-[#101d35] focus:ring-[#18bd8b]">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>Enregistrer les droits</x-primary-button>
                    <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
