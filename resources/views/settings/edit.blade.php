@php
    $tenantStorage = app(\App\Services\TenantStorageService::class);
    $logoUrl = (!empty($company['logo_path']) && $tenantStorage->mediaExists($company['logo_path']))
        ? $tenantStorage->mediaUrl($company['logo_path'])
        : null;
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Paramètres de l'entreprise" :subtitle="'Configuration complète de ' . $company['name'] . ' — identité, secteur, unités, paiements et sauvegarde'" icon="settings" color="#64748B">
            @can('audit.view')
                <a href="{{ route('audit.index') }}" class="sp-btn-secondary">
                    <x-icon name="history" class="w-4 h-4 text-[#64748B]" />
                    <span>Journal</span>
                </a>
            @endcan
            <a href="{{ route('settings.backup') }}" class="sp-btn-dark">
                <x-icon name="database-backup" class="w-4 h-4 text-[#10B981]" />
                <span>Sauvegarde JSON</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="w-full p-4 sm:p-6 lg:p-8 space-y-6">
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm space-y-1">
                <div class="font-semibold">Veuillez corriger les erreurs suivantes :</div>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Formulaire principal pleine largeur : Identité, Logo, Facturation & Affichage --}}
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                {{-- Colonne 1 & 2 : Identité de l'entreprise + Facturation --}}
                <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-6">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-bold text-[#101d35]">Informations générales & Facturation</h2>
                        <p class="text-xs text-slate-500">Ces informations apparaissent sur vos factures, reçus de paiement et relevés PDF.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="company_name" class="block text-sm font-semibold text-slate-700 mb-1">
                                Nom de l'entreprise <span class="text-red-500">*</span>
                            </label>
                            <input id="company_name" name="company_name" type="text" required
                                   value="{{ old('company_name', $company['name']) }}"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        </div>

                        <div>
                            <label for="company_phone" class="block text-sm font-semibold text-slate-700 mb-1">Téléphone</label>
                            <input id="company_phone" name="company_phone" type="text"
                                   value="{{ old('company_phone', $company['phone']) }}"
                                   placeholder="+229 01 00 00 00"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        </div>

                        <div>
                            <label for="company_email" class="block text-sm font-semibold text-slate-700 mb-1">Adresse e-mail professionnelle</label>
                            <input id="company_email" name="company_email" type="email"
                                   value="{{ old('company_email', $company['email']) }}"
                                   placeholder="contact@entreprise.com"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        </div>

                        <div>
                            <label for="business_sector" class="block text-sm font-semibold text-slate-700 mb-1">Secteur d'activité</label>
                            <select id="business_sector" name="business_sector"
                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                                @foreach ($sectors as $sectorCode => $sectorLabel)
                                    <option value="{{ $sectorCode }}" @selected(old('business_sector', $company['business_sector']) === $sectorCode)>
                                        {{ $sectorLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600 mt-1.5 cursor-pointer">
                                <input type="checkbox" name="seed_sector_categories" value="1" class="rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                                <span>Créer les catégories recommandées pour ce secteur</span>
                            </label>
                        </div>

                        <div>
                            <label for="currency" class="block text-sm font-semibold text-slate-700 mb-1">Devise principale</label>
                            <select id="currency" name="currency"
                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                                <option value="XOF" @selected(old('currency', $company['currency']) === 'XOF')>FCFA (XOF)</option>
                                <option value="EUR" @selected(old('currency', $company['currency']) === 'EUR')>Euro (EUR)</option>
                                <option value="USD" @selected(old('currency', $company['currency']) === 'USD')>Dollar US (USD)</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label for="units_list" class="block text-sm font-semibold text-slate-700 mb-1">
                                Unités de mesure personnalisées (séparées par des virgules)
                            </label>
                            <input id="units_list" name="units_list" type="text"
                                   value="{{ old('units_list', implode(', ', $company['units'])) }}"
                                   placeholder="pièce, carton, paquet, boîte, kg, g, L, m"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        </div>

                        <div class="md:col-span-2">
                            <span class="block text-sm font-semibold text-slate-700 mb-1.5">Méthodes de vente actives</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($availableSaleMethods as $mCode => $mLabel)
                                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 bg-slate-50 px-3 py-2 rounded-lg border border-slate-200 cursor-pointer">
                                        <input type="checkbox" name="sale_methods[]" value="{{ $mCode }}"
                                               @checked(in_array($mCode, old('sale_methods', $company['sale_methods']), true))
                                               class="rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                                        <span>{{ $mLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="company_address" class="block text-sm font-semibold text-slate-700 mb-1">Adresse physique / Siège</label>
                            <input id="company_address" name="company_address" type="text"
                                   value="{{ old('company_address', $company['address']) }}"
                                   placeholder="Quartier, Rue, Ville, Pays"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        </div>

                        <div>
                            <label for="default_stock_alert" class="block text-sm font-semibold text-slate-700 mb-1">
                                Seuil d'alerte stock par défaut
                            </label>
                            <input id="default_stock_alert" name="default_stock_alert" type="number" min="0" max="10000" required
                                   value="{{ old('default_stock_alert', $company['default_stock_alert']) }}"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                            <p class="text-xs text-slate-400 mt-1">Valeur proposée lors de la création de nouveaux produits.</p>
                        </div>

                        <div>
                            <label for="invoice_footer" class="block text-sm font-semibold text-slate-700 mb-1">Mention de bas de facture PDF</label>
                            <input id="invoice_footer" name="invoice_footer" type="text"
                                   value="{{ old('invoice_footer', $company['invoice_footer']) }}"
                                   placeholder="Merci pour votre confiance !"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        </div>
                    </div>
                </div>

                {{-- Colonne 3 : Logo & Préférences d'affichage --}}
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-6">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-bold text-[#101d35]">Logo & Interface</h2>
                        <p class="text-xs text-slate-500">Personnalisez votre identité visuelle et le confort de navigation.</p>
                    </div>

                    <div class="space-y-3">
                        <label for="logo" class="block text-sm font-semibold text-slate-700">Logo de l'entreprise</label>
                        <div class="flex items-center gap-4">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo {{ $company['name'] }}"
                                     class="w-16 h-16 rounded-xl object-cover border border-slate-200 bg-white p-1 shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-xl bg-[#101d35] text-[#18bd8b] flex items-center justify-center font-black text-2xl shrink-0">
                                    {{ mb_strtoupper(mb_substr($company['name'], 0, 1)) }}
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <input id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.webp"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#101d35] file:text-white hover:file:bg-[#172b49]">
                                <p class="text-[11px] text-slate-400 mt-1">PNG, JPG ou WEBP (max 2 Mo).</p>
                            </div>
                        </div>

                        @if ($logoUrl)
                            <label class="inline-flex items-center gap-2 text-xs text-red-600 font-medium cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                <span>Supprimer le logo actuel</span>
                            </label>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-4">
                        <div>
                            <label for="items_per_page" class="block text-sm font-semibold text-slate-700 mb-1">
                                Éléments par page (tableaux)
                            </label>
                            <select id="items_per_page" name="items_per_page"
                                    class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                                @foreach ([10, 20, 30, 50, 100] as $perPage)
                                    <option value="{{ $perPage }}" @selected((int) old('items_per_page', $company['items_per_page']) === $perPage)>
                                        {{ $perPage }} lignes par page
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="compact_sidebar" value="1"
                                   @checked(old('compact_sidebar', $company['compact_sidebar']))
                                   class="mt-0.5 rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                            <span class="text-sm text-slate-700">
                                <span class="font-semibold block">Barre de navigation compacte</span>
                                <span class="text-xs text-slate-400">Réduit légèrement l'espacement du menu horizontal sur ordinateur.</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm shadow-sm transition">
                    Enregistrer tous les paramètres
                </button>
            </div>
        </form>

        {{-- Moyens de paiement + Sécurité & Sauvegarde --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            {{-- Moyens de paiement configurables --}}
            <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#101d35]">Moyens de paiement configurables</h2>
                        <p class="text-xs text-slate-500">Activez, désactivez ou ajoutez les modes disponibles dans vos ventes, achats et dépenses.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.payment-methods.store') }}"
                      class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end bg-slate-50 p-4 rounded-xl border border-slate-200">
                    @csrf
                    <div class="flex-1">
                        <label for="pm_name" class="block text-xs font-semibold text-slate-600 mb-1">Nouveau moyen de paiement</label>
                        <input id="pm_name" name="name" type="text" required maxlength="60"
                               placeholder="Ex : Wave, Orange Money, Chèque entreprise"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 pb-2 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" class="rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                        <span>Définir par défaut</span>
                    </label>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-[#101d35] hover:bg-[#172b49] text-white text-sm font-semibold transition">
                        + Ajouter
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold">Libellé</th>
                                <th class="px-4 py-2.5 font-semibold">Code</th>
                                <th class="px-4 py-2.5 font-semibold">Statut</th>
                                <th class="px-4 py-2.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($paymentMethods as $pm)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-800">
                                        {{ $pm->name }}
                                        @if ($pm->is_default)
                                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#18bd8b]/20 text-[#101d35]">
                                                Par défaut
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $pm->code }}</td>
                                    <td class="px-4 py-3">
                                        @if ($pm->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Actif</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">Inactif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                        @unless ($pm->is_default)
                                            <form method="POST" action="{{ route('settings.payment-methods.default', $pm) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="text-xs font-semibold text-[#101d35] hover:text-[#18bd8b]">
                                                    Définir par défaut
                                                </button>
                                            </form>
                                        @endunless
                                        <form method="POST" action="{{ route('settings.payment-methods.toggle', $pm) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold border {{ $pm->is_active ? 'border-amber-300 text-amber-700 hover:bg-amber-50' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $pm->is_active ? 'Désactiver' : 'Activer' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-500">Aucun moyen de paiement configuré.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Sécurité & Sauvegarde --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-[#101d35]">Sécurité & Sauvegarde Cloud</h2>
                    <p class="text-xs text-slate-500">Contrôle d'accès, stockage persistant ({{ strtoupper($mediaDisk ?? 'public') }}) et sauvegardes automatiques quotidiennes ({{ strtoupper($backupDisk ?? 'local') }}).</p>
                </div>

                <div class="rounded-xl bg-[#101d35] text-white p-4 space-y-1.5">
                    <div class="text-xs uppercase tracking-wider text-[#aab8ca]">Espace entreprise</div>
                    <div class="text-lg font-extrabold text-[#18bd8b]">{{ $companyModel->name }}</div>
                    <div class="text-xs text-slate-300">Statut : <span class="font-semibold text-white">{{ $companyModel->isActive() ? 'Actif' : ucfirst($companyModel->status) }}</span></div>
                </div>

                <div class="space-y-3 text-sm">
                    <a href="{{ route('profile.edit') }}"
                       class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-[#18bd8b] transition">
                        <div>
                            <div class="font-semibold text-[#101d35]">Mot de passe & profil</div>
                            <div class="text-xs text-slate-500">Mettre à jour vos identifiants personnels</div>
                        </div>
                        <span class="text-xs font-bold text-[#18bd8b]">Ouvrir →</span>
                    </a>

                    <a href="{{ route('admin.roles.index') }}"
                       class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-[#18bd8b] transition">
                        <div>
                            <div class="font-semibold text-[#101d35]">Rôles & permissions</div>
                            <div class="text-xs text-slate-500">Gérer les autorisations par rôle</div>
                        </div>
                        <span class="text-xs font-bold text-[#18bd8b]">Configurer →</span>
                    </a>

                    @can('audit.view')
                        <a href="{{ route('audit.index') }}"
                           class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-[#18bd8b] transition">
                            <div>
                                <div class="font-semibold text-[#101d35]">Journal d'activité</div>
                                <div class="text-xs text-slate-500">Audit complet de votre entreprise</div>
                            </div>
                            <span class="text-xs font-bold text-[#18bd8b]">Consulter →</span>
                        </a>
                    @endcan

                    <a href="{{ route('settings.backup') }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-emerald-50 border border-emerald-200 hover:bg-emerald-100/70 transition">
                        <div>
                            <div class="font-semibold text-emerald-950">Sauvegarde complète JSON</div>
                            <div class="text-xs text-emerald-700">Télécharge uniquement les données de votre entreprise</div>
                        </div>
                        <span class="text-xs font-bold text-emerald-800">Exporter ↓</span>
                    </a>

                    <form method="POST" action="{{ route('settings.restore') }}" enctype="multipart/form-data"
                          class="p-3 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                        @csrf
                        <label for="backup_file" class="block text-xs font-semibold text-[#101d35]">Restaurer une sauvegarde JSON</label>
                        <input id="backup_file" name="backup_file" type="file" required accept=".json,application/json"
                               class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#101d35] file:text-white">
                        <button type="submit" class="w-full py-2 rounded-lg bg-[#101d35] hover:bg-[#172b49] text-white text-xs font-semibold transition">
                            Restaurer les données
                        </button>
                    </form>

                    {{-- Points de sauvegarde automatiques & manuels --}}
                    <div class="p-3 rounded-xl border border-slate-200 bg-white space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-[#101d35]">Points de sauvegarde cloud</div>
                                <div class="text-[11px] text-slate-500">Exécution quotidienne automatique + rétention 30 jours</div>
                            </div>
                            <form method="POST" action="{{ route('settings.backups.snapshot') }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#10B981] hover:bg-[#059669] text-white text-[11px] font-bold transition whitespace-nowrap">
                                    + Créer maintenant
                                </button>
                            </form>
                        </div>

                        @if (!empty($snapshots))
                            <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 border border-slate-100 rounded-lg">
                                @foreach ($snapshots as $snap)
                                    <div class="px-2.5 py-2 flex items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <div class="font-medium text-slate-800 truncate" title="{{ $snap['filename'] }}">{{ $snap['filename'] }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $snap['last_modified_formatted'] }} · {{ number_format(max(1, (int) ceil($snap['size'] / 1024)), 0, ',', ' ') }} Ko</div>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <a href="{{ route('settings.backups.download', $snap['filename']) }}"
                                               class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold">
                                                ↓
                                            </a>
                                            <form method="POST" action="{{ route('settings.backups.restore', $snap['filename']) }}"
                                                  onsubmit="return confirm('Restaurer ce point de sauvegarde ? Les données manquantes seront réimportées.');">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-semibold">
                                                    Restaurer
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('settings.backups.destroy', $snap['filename']) }}"
                                                  onsubmit="return confirm('Supprimer ce snapshot ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-semibold">
                                                    ×
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-[11px] text-slate-400 italic">Aucun point de sauvegarde enregistré pour le moment.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
