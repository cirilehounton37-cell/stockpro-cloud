@php
    $inDrawer = (bool) ($inDrawer ?? false);
    $idPrefix = $inDrawer ? 'drawer_client_' : 'page_client_';
    $hasClientErrors = $errors->any() && (! $inDrawer || old('_drawer') === 'client_create');
@endphp

@if ($hasClientErrors)
    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
        <div class="font-bold flex items-center gap-1.5">
            <x-icon name="alert-triangle" class="w-4 h-4 text-[#EF4444] shrink-0" />
            <span>Impossible d'enregistrer le client. Vérifiez les champs :</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5 pl-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Section 1 : Identité & Contact (Cyan / Bleu) --}}
<section class="rounded-xl border border-[#CFFAFE] bg-white overflow-hidden shadow-sm">
    <div class="px-4 py-2.5 bg-[#ECFEFF] border-b border-[#CFFAFE] flex items-center gap-2.5">
        <span class="w-6 h-6 rounded-full bg-[#06B6D4] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="user" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#155E75]">Coordonnées du client</h3>
    </div>

    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
        <div>
            <label for="{{ $idPrefix }}name" class="block text-xs font-bold text-slate-800 mb-1">
                Nom et prénom <span class="text-red-500">*</span>
            </label>
            <input id="{{ $idPrefix }}name" name="name" type="text" required
                   value="{{ old('name', $client->name ?? '') }}"
                   placeholder="Ex. Jean Kouassi"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}phone" class="block text-xs font-bold text-slate-800 mb-1">
                Téléphone
            </label>
            <input id="{{ $idPrefix }}phone" name="phone" type="text"
                   value="{{ old('phone', $client->phone ?? '') }}"
                   placeholder="Ex. +229 01 97 00 00 00"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
        </div>

        <div class="sm:col-span-2">
            <label for="{{ $idPrefix }}email" class="block text-xs font-bold text-slate-800 mb-1">
                Adresse e-mail
            </label>
            <input id="{{ $idPrefix }}email" name="email" type="email"
                   value="{{ old('email', $client->email ?? '') }}"
                   placeholder="client@exemple.com"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#06B6D4] focus:ring-[#06B6D4]" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
    </div>
</section>

{{-- Section 2 : Localisation & Informations complémentaires (Bleu) --}}
<section class="rounded-xl border border-[#DBEAFE] bg-white overflow-hidden shadow-sm">
    <div class="px-4 py-2.5 bg-[#EFF6FF] border-b border-[#DBEAFE] flex items-center gap-2.5">
        <span class="w-6 h-6 rounded-full bg-[#2563EB] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="info" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#1D4ED8]">Adresse &amp; informations complémentaires</h3>
    </div>

    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
        <div>
            <label for="{{ $idPrefix }}address" class="block text-xs font-bold text-slate-800 mb-1">
                Adresse
            </label>
            <input id="{{ $idPrefix }}address" name="address" type="text"
                   value="{{ old('address', $client->address ?? '') }}"
                   placeholder="Quartier, rue..."
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('address')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}city" class="block text-xs font-bold text-slate-800 mb-1">
                Ville ou localité
            </label>
            <input id="{{ $idPrefix }}city" name="city" type="text"
                   value="{{ old('city', $client->city ?? '') }}"
                   placeholder="Ex. Cotonou, Abidjan, Lomé..."
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('city')" class="mt-1" />
        </div>

        <div class="sm:col-span-2">
            <label for="{{ $idPrefix }}notes" class="block text-xs font-bold text-slate-800 mb-1">
                Informations complémentaires
            </label>
            <textarea id="{{ $idPrefix }}notes" name="notes" rows="3"
                      placeholder="Remarques, préférences, conditions de crédit..."
                      class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('notes', $client->notes ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-1" />
        </div>
    </div>
</section>
