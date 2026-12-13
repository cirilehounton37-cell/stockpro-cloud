<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Modifier l'employé : {{ $user->name }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="name" value="Nom complet *" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="email" value="Email *" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="phone" value="Téléphone" />
                            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $user->phone)" />
                        </div>
                        <div>
                            <x-input-label for="job_title" value="Poste / Fonction" />
                            <x-text-input id="job_title" name="job_title" type="text" class="mt-1 block w-full" :value="old('job_title', $user->job_title)" />
                        </div>
                        <div>
                            <x-input-label for="hired_at" value="Date d'embauche" />
                            <x-text-input id="hired_at" name="hired_at" type="date" class="mt-1 block w-full" :value="old('hired_at', $user->hired_at?->format('Y-m-d'))" />
                        </div>
                        <div>
                            <x-input-label for="role" value="Rôle principal *" />
                            <select id="role" name="role" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}" @selected(old('role', $user->roles->first()?->name) === $role->name)>
                                        {{ ucfirst(str_replace('_', ' ', $role->name)) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="password" value="Nouveau mot de passe (optionnel)" />
                            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" />
                        </div>
                    </div>

                    @if ($user->id !== Auth::id())
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-gray-300 text-[#18bd8b]">
                            <span>Compte actif (autorisé à se connecter)</span>
                        </label>
                    @endif

                    @if (isset($permissionGroups))
                        <details class="rounded-lg border border-slate-200 p-3 bg-slate-50">
                            <summary class="cursor-pointer text-xs font-bold text-[#101d35]">Permissions individuelles supplémentaires</summary>
                            <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2 text-xs">
                                @foreach ($permissionGroups as $gName => $perms)
                                    <div class="p-2 bg-white rounded border">
                                        <div class="font-bold text-slate-700 mb-1">{{ $gName }}</div>
                                        @foreach ($perms as $perm => $label)
                                            <label class="flex items-center gap-2 py-0.5">
                                                <input type="checkbox" name="direct_permissions[]" value="{{ $perm }}"
                                                       @checked(in_array($perm, old('direct_permissions', $userDirectPermissions ?? []), true))
                                                       class="rounded border-gray-300 text-[#18bd8b]">
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    <div class="flex items-center gap-4 pt-2">
                        <x-primary-button>Enregistrer</x-primary-button>
                        <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
