@php
    $has = fn (string $role, string $permission) => $roles[$role]->permissions->contains('name', $permission);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Droits d'accès</h2>
            <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:underline">Retour aux utilisateurs</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm text-gray-600">
                Cochez ce que chaque rôle a le droit de faire. L'administrateur a toujours tous les droits.
                Les gestions des utilisateurs et des paramètres de l'entreprise restent réservées à l'administrateur.
                Quand vous autorisez une action, le droit de consulter la liste correspondante est ajouté automatiquement.
                Les changements s'appliquent dès l'enregistrement.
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
                                <th class="px-4 py-3 text-center">Gérant</th>
                                <th class="px-4 py-3 text-center">Vendeur</th>
                                <th class="px-4 py-3 text-center">Comptable</th>
                            </tr>
                        </thead>
                        @foreach ($groups as $groupName => $permissions)
                            <tbody class="divide-y border-t">
                                <tr class="bg-gray-100">
                                    <td colspan="5" class="px-4 py-2 font-semibold text-gray-700">{{ $groupName }}</td>
                                </tr>
                                @foreach ($permissions as $permission => $label)
                                    <tr>
                                        <td class="px-4 py-2">{{ $label }}</td>
                                        <td class="px-4 py-2 text-center">
                                            <input type="checkbox" checked disabled class="rounded border-gray-300 text-gray-400">
                                        </td>
                                        @foreach (['gerant', 'vendeur', 'comptable'] as $role)
                                            <td class="px-4 py-2 text-center">
                                                @if (isset($roles[$role]))
                                                    <input type="checkbox"
                                                           name="permissions[{{ $role }}][]"
                                                           value="{{ $permission }}"
                                                           @checked($has($role, $permission))
                                                           class="rounded border-gray-300 text-gray-800 focus:ring-gray-500">
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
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