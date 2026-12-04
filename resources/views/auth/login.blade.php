<x-guest-layout>
    <h1 class="text-xl font-bold text-[#101d35] mb-1">Connexion à votre espace</h1>
    <p class="text-sm text-slate-500 mb-5">Accédez à votre gestion commerciale et de stock.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Mot de passe" />
            <x-text-input id="password" class="block mt-1 w-full"
                          type="password"
                          name="password"
                          required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-[#18bd8b] shadow-sm focus:ring-[#18bd8b]" name="remember">
                <span class="ms-2 text-sm text-slate-600">Se souvenir de moi</span>
            </label>

            @if (Route::has('password.request'))
                <a class="underline text-sm text-slate-600 hover:text-[#101d35]" href="{{ route('password.request') }}">
                    Mot de passe oublié ?
                </a>
            @endif
        </div>

        <div class="mt-6 flex items-center justify-between gap-3">
            @if (Route::has('register'))
                <a class="text-sm font-semibold text-[#101d35] hover:text-[#18bd8b]" href="{{ route('register') }}">
                    Créer une entreprise
                </a>
            @endif

            <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm rounded-lg transition">
                Se connecter
            </button>
        </div>
    </form>
</x-guest-layout>
