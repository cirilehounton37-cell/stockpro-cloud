<x-super-admin-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-[#101d35]">Paramètres globaux de la plateforme</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('super-admin.settings.update') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf
            @method('PUT')

            <div>
                <label for="platform_name" class="block text-sm font-semibold text-slate-700 mb-1">Nom de la plateforme</label>
                <input id="platform_name" name="platform_name" type="text" value="{{ old('platform_name', $settings['platform_name']) }}" required class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            <div>
                <label for="support_email" class="block text-sm font-semibold text-slate-700 mb-1">Email support</label>
                <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $settings['support_email']) }}" required class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            <div>
                <label for="support_phone" class="block text-sm font-semibold text-slate-700 mb-1">Téléphone support</label>
                <input id="support_phone" name="support_phone" type="text" value="{{ old('support_phone', $settings['support_phone']) }}" class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            <div>
                <label for="default_plan" class="block text-sm font-semibold text-slate-700 mb-1">Plan par défaut à l'inscription</label>
                <select id="default_plan" name="default_plan" class="w-full rounded-lg border-slate-300 text-sm">
                    @foreach (['free' => 'Gratuit', 'starter' => 'Starter', 'pro' => 'Pro', 'enterprise' => 'Entreprise'] as $code => $label)
                        <option value="{{ $code }}" @selected(old('default_plan', $settings['default_plan']) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="trial_days" class="block text-sm font-semibold text-slate-700 mb-1">Durée d'essai par défaut (jours)</label>
                <input id="trial_days" name="trial_days" type="number" min="0" max="365" value="{{ old('trial_days', $settings['trial_days']) }}" required class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            <div class="flex items-center pt-5">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="registrations_open" value="1" @checked(old('registrations_open', $settings['registrations_open'])) class="rounded border-slate-300 text-[#18bd8b]">
                    Autoriser les nouvelles inscriptions d'entreprises
                </label>
            </div>

            <div class="md:col-span-2 pt-2">
                <button type="submit" class="px-6 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm rounded-lg transition">
                    Enregistrer les paramètres globaux
                </button>
            </div>
        </form>
    </div>
</x-super-admin-layout>
