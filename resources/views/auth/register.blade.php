<x-guest-layout>
    <h1 class="text-xl font-bold text-[#101d35] mb-1">Créer votre espace entreprise</h1>
    <p class="text-sm text-slate-500 mb-5">Démarrez votre gestion de stock sur STOCKPRO CLOUD.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <x-input-label for="company_name" value="Nom de l'entreprise ou boutique" />
            <x-text-input id="company_name" class="block mt-1 w-full" type="text" name="company_name" :value="old('company_name')" required autofocus />
            <x-input-error :messages="$errors->get('company_name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="company_phone" value="Téléphone (facultatif)" />
            <x-text-input id="company_phone" class="block mt-1 w-full" type="text" name="company_phone" :value="old('company_phone')" />
            <x-input-error :messages="$errors->get('company_phone')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="name" value="Votre nom complet" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Mot de passe" />
            <x-text-input id="password" class="block mt-1 w-full"
                          type="password"
                          name="password"
                          required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                          type="password"
                          name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6">
            <a class="underline text-sm text-slate-600 hover:text-[#101d35]" href="{{ route('login') }}">
                Déjà inscrit ?
            </a>

            <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm rounded-lg transition">
                Créer mon espace
            </button>
        </div>
    </form>
</x-guest-layout>
