@php
    $inDrawer = (bool) ($inDrawer ?? false);
    $idPrefix = $inDrawer ? 'drawer_supplier_' : 'page_supplier_';
    $hasSupplierErrors = $errors->any() && (! $inDrawer || old('_drawer') === 'supplier_create');
@endphp

@if ($hasSupplierErrors)
    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
        <div class="font-bold flex items-center gap-1.5">
            <x-icon name="alert-triangle" class="w-4 h-4 text-[#EF4444] shrink-0" />
            <span>Impossible d'enregistrer le fournisseur. Vérifiez les champs :</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5 pl-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Section 1 : Entreprise & Contact (Ambre / Orange) --}}
<section class="rounded-xl border border-[#FED7AA] bg-white overflow-hidden shadow-sm">
    <div class="px-4 py-2.5 bg-[#FFF7ED] border-b border-[#FED7AA] flex items-center gap-2.5">
        <span class="w-6 h-6 rounded-full bg-[#F97316] text-white inline-flex items-center justify-center shrink-0">
            <x-icon name="factory" class="w-3.5 h-3.5" />
        </span>
        <h3 class="text-sm font-bold text-[#9A3412]">Identité &amp; contact fournisseur</h3>
    </div>

    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
        <div>
            <label for="{{ $idPrefix }}company_name" class="block text-xs font-bold text-slate-800 mb-1">
                Nom de l'entreprise
            </label>
            <input id="{{ $idPrefix }}company_name" name="company_name" type="text"
                   value="{{ old('company_name', $supplier->company_name ?? '') }}"
                   placeholder="Ex. Distribution Plus SARL"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]" />
            <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}name" class="block text-xs font-bold text-slate-800 mb-1">
                Nom du contact <span class="text-red-500">*</span>
            </label>
            <input id="{{ $idPrefix }}name" name="name" type="text" required
                   value="{{ old('name', $supplier->name ?? '') }}"
                   placeholder="Ex. Marc Dossou"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}phone" class="block text-xs font-bold text-slate-800 mb-1">
                Téléphone
            </label>
            <input id="{{ $idPrefix }}phone" name="phone" type="text"
                   value="{{ old('phone', $supplier->phone ?? '') }}"
                   placeholder="Ex. +229 01 96 00 00 00"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]" />
            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}email" class="block text-xs font-bold text-slate-800 mb-1">
                Adresse e-mail
            </label>
            <input id="{{ $idPrefix }}email" name="email" type="email"
                   value="{{ old('email', $supplier->email ?? '') }}"
                   placeholder="contact@fournisseur.com"
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#F97316] focus:ring-[#F97316]" />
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
                   value="{{ old('address', $supplier->address ?? '') }}"
                   placeholder="Zone, rue, repère..."
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('address')" class="mt-1" />
        </div>

        <div>
            <label for="{{ $idPrefix }}city" class="block text-xs font-bold text-slate-800 mb-1">
                Ville ou localité
            </label>
            <input id="{{ $idPrefix }}city" name="city" type="text"
                   value="{{ old('city', $supplier->city ?? '') }}"
                   placeholder="Ex. Cotonou, Lomé..."
                   class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]" />
            <x-input-error :messages="$errors->get('city')" class="mt-1" />
        </div>

        <div class="sm:col-span-2">
            <label for="{{ $idPrefix }}notes" class="block text-xs font-bold text-slate-800 mb-1">
                Informations complémentaires
            </label>
            <textarea id="{{ $idPrefix }}notes" name="notes" rows="3"
                      placeholder="Conditions de livraison, délais de règlement..."
                      class="block w-full rounded-lg border-slate-300 shadow-sm text-sm py-2 px-3 focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('notes', $supplier->notes ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-1" />
        </div>
    </div>
</section>
