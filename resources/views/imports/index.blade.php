<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-[#101d35]">Importer depuis Excel (.xlsx / .xls / .csv)</h1>
                <p class="text-sm text-slate-500">
                    Chargez vos fichiers Excel existants pour afficher directement vos clients et ventes dans STOCKPRO CLOUD.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('clients.view')
                    <a href="{{ route('clients.index') }}"
                       class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold uppercase tracking-wide transition">
                        Voir les clients
                    </a>
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.index') }}"
                       class="px-3.5 py-2 rounded-lg bg-[#101d35] hover:bg-[#172b49] text-white text-xs font-semibold uppercase tracking-wide transition">
                        Voir les ventes
                    </a>
                @endcan
            </div>
        </div>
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
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('import_errors') && count(session('import_errors')) > 0)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm space-y-2">
                <div class="font-bold">Détails des lignes ignorées ou avertissements :</div>
                <ul class="list-disc pl-5 space-y-1 max-h-48 overflow-y-auto text-xs">
                    @foreach (session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            {{-- Carte 1 : Importer des Clients --}}
            @can('clients.create')
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 flex flex-col justify-between space-y-5">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-lg font-bold text-[#101d35]">1. Importer vos Clients</h2>
                                <p class="text-xs text-slate-500">Importez la liste de vos clients en une seule fois (déduplication automatique par téléphone ou nom).</p>
                            </div>
                            <a href="{{ route('imports.templates.clients') }}"
                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#101d35] text-xs font-semibold transition">
                                ↓ Modèle Excel Clients
                            </a>
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600 space-y-1.5">
                            <div class="font-bold text-[#101d35]">Colonnes reconnues dans votre fichier Excel :</div>
                            <div>• <span class="font-mono font-semibold">nom</span> (ou <span class="font-mono">client</span>, <span class="font-mono">nom_client</span>) — <strong>obligatoire</strong></div>
                            <div>• <span class="font-mono font-semibold">telephone</span> (ou <span class="font-mono">tel</span>, <span class="font-mono">phone</span>)</div>
                            <div>• <span class="font-mono font-semibold">email</span></div>
                            <div>• <span class="font-mono font-semibold">adresse</span></div>
                        </div>

                        <form method="POST" action="{{ route('imports.clients') }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="clients_file" class="block text-sm font-semibold text-slate-700 mb-1">
                                    Fichier Excel Clients (.xlsx, .xls, .csv)
                                </label>
                                <input id="clients_file" name="file" type="file" required accept=".xlsx,.xls,.csv"
                                       class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#101d35] file:text-white hover:file:bg-[#172b49]">
                            </div>

                            <button type="submit"
                                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm transition">
                                Importer les clients
                            </button>
                        </form>
                    </div>
                </div>
            @endcan

            {{-- Carte 2 : Importer des Ventes --}}
            @can('sales.create')
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 flex flex-col justify-between space-y-5">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-lg font-bold text-[#101d35]">2. Importer vos Ventes</h2>
                                <p class="text-xs text-slate-500">Importez vos ventes passées ou récentes. Les lignes avec le même numéro de facture sont regroupées automatiquement.</p>
                            </div>
                            <a href="{{ route('imports.templates.sales') }}"
                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#101d35] text-xs font-semibold transition">
                                ↓ Modèle Excel Ventes
                            </a>
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600 space-y-1.5">
                            <div class="font-bold text-[#101d35]">Colonnes reconnues dans votre fichier Excel :</div>
                            <div>• <span class="font-mono font-semibold">date</span> (ex : 04/12/2026) • <span class="font-mono font-semibold">numero_facture</span> (optionnel)</div>
                            <div>• <span class="font-mono font-semibold">client</span> &amp; <span class="font-mono font-semibold">telephone_client</span> (créé automatiquement si absent)</div>
                            <div>• <span class="font-mono font-semibold">produit</span> (ou <span class="font-mono">reference</span>), <span class="font-mono font-semibold">quantite</span>, <span class="font-mono font-semibold">prix_unitaire</span>, <span class="font-mono font-semibold">remise</span></div>
                            <div>• <span class="font-mono font-semibold">montant_total</span>, <span class="font-mono font-semibold">montant_paye</span>, <span class="font-mono font-semibold">mode_paiement</span> (Espèces, Mobile Money, Crédit…)</div>
                        </div>

                        <form method="POST" action="{{ route('imports.sales') }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="sales_file" class="block text-sm font-semibold text-slate-700 mb-1">
                                    Fichier Excel Ventes (.xlsx, .xls, .csv)
                                </label>
                                <input id="sales_file" name="file" type="file" required accept=".xlsx,.xls,.csv"
                                       class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#101d35] file:text-white hover:file:bg-[#172b49]">
                            </div>

                            <div class="space-y-2 text-xs text-slate-700 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                                <label class="flex items-start gap-2 cursor-pointer">
                                    <input type="checkbox" name="create_missing_products" value="1" checked
                                           class="mt-0.5 rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                                    <span>Créer automatiquement les produits absents du catalogue (dans la catégorie « Import Excel »)</span>
                                </label>
                                <label class="flex items-start gap-2 cursor-pointer">
                                    <input type="checkbox" name="deduct_stock" value="1"
                                           class="mt-0.5 rounded border-slate-300 text-[#18bd8b] focus:ring-[#18bd8b]">
                                    <span>Déduire ces ventes du stock actuel (laisser décoché pour un historique déjà compté dans votre stock actuel)</span>
                                </label>
                            </div>

                            <button type="submit"
                                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm transition">
                                Importer les ventes
                            </button>
                        </form>
                    </div>
                </div>
            @endcan

            {{-- Carte 3 : Importer des Produits --}}
            @can('products.manage')
                <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-lg font-bold text-[#101d35]">3. Importer votre Catalogue Produits</h2>
                            <p class="text-xs text-slate-500">Importez vos articles en masse (désignation, marque, catégorie, référence, code-barres, prix achat/vente, stock initial et seuil).</p>
                        </div>
                        <a href="{{ route('imports.templates.products') }}"
                           class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#101d35] text-xs font-semibold transition">
                            ↓ Modèle Excel Produits
                        </a>
                    </div>

                    <form method="POST" action="{{ route('imports.products') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-end gap-4">
                        @csrf
                        <div class="flex-1">
                            <label for="products_file" class="block text-sm font-semibold text-slate-700 mb-1">
                                Fichier Excel Produits (.xlsx, .xls, .csv)
                            </label>
                            <input id="products_file" name="file" type="file" required accept=".xlsx,.xls,.csv"
                                   class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#101d35] file:text-white hover:file:bg-[#172b49]">
                        </div>
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] font-bold text-sm transition shrink-0">
                            Importer les produits
                        </button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
