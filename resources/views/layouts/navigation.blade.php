@php
    $user = Auth::user();
    $company = $user?->company;
    $companyName = $company?->name ?: 'STOCKPRO CLOUD';
    $companyPrefs = is_array($company?->settings) ? $company->settings : [];
    $compactNav = (bool) ($companyPrefs['compact_sidebar'] ?? false);
    $logoUrl = ($company?->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($company->logo_path))
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path)
        : null;

    $commercialActive = request()->routeIs('sales.*', 'clients.*', 'debts.*', 'payments.*', 'imports.*', 'cash.*', 'quotes.*', 'orders.*', 'returns.*');
    $catalogActive = request()->routeIs('products.*', 'categories.*', 'stock.*', 'inventory.*', 'losses.*', 'stores.*', 'transfers.*', 'promotions.*', 'tracking.*');
    $supplyActive = request()->routeIs('purchases.*', 'suppliers.*');
    $financeActive = request()->routeIs('expenses.*', 'reports.*');
    $adminActive = request()->routeIs('admin.*', 'audit.*', 'settings.*');

    $topItemClass = function (bool $active) use ($compactNav): string {
        $pad = $compactNav
            ? 'px-2 py-1.5 text-sm xl:text-[15px]'
            : 'px-2 xl:px-3 2xl:px-3.5 py-1.5 text-[15px] xl:text-base';
        return $active
            ? "inline-flex items-center gap-1 {$pad} rounded-lg font-bold bg-[#18bd8b] text-[#101d35] shadow-sm transition whitespace-nowrap shrink-0"
            : "inline-flex items-center gap-1 {$pad} rounded-lg font-semibold text-slate-200 hover:bg-[#172b49] hover:text-white transition whitespace-nowrap shrink-0";
    };

    $dropdownItemClass = fn (bool $active): string => $active
        ? 'flex items-center justify-between px-3.5 py-2 rounded-lg text-[15px] font-bold bg-[#18bd8b] text-[#101d35] transition'
        : 'flex items-center justify-between px-3.5 py-2 rounded-lg text-[15px] font-medium text-slate-200 hover:bg-[#101d35] hover:text-white transition';
@endphp

{{-- Barre de navigation HORIZONTALE Bleu Nuit & Vert --}}
<nav class="sticky top-0 z-40 w-full bg-[#101d35] text-white border-b border-white/10 shadow-md">
    <div class="w-full px-3 sm:px-5 xl:px-6">
        <div class="flex items-center justify-between h-16 gap-2 xl:gap-4">
            {{-- Gauche : Logo & Entreprise --}}
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="w-8 h-8 xl:w-9 xl:h-9 rounded-lg object-cover bg-white p-0.5 shrink-0">
                @else
                    <span class="w-8 h-8 xl:w-9 xl:h-9 rounded-lg bg-[#18bd8b] text-[#101d35] flex items-center justify-center font-black text-base xl:text-lg shrink-0">
                        S
                    </span>
                @endif
                <div class="leading-tight">
                    <div class="font-extrabold tracking-tight text-base xl:text-lg text-white whitespace-nowrap">
                        STOCKPRO <span class="text-[#18bd8b]">CLOUD</span>
                    </div>
                    <div class="text-xs text-[#aab8ca] truncate max-w-[115px] xl:max-w-[160px]" title="{{ $companyName }}">
                        {{ $companyName }}
                    </div>
                </div>
            </a>

            {{-- Centre : Liens horizontaux Desktop --}}
            <div class="hidden lg:flex flex-1 items-center justify-center gap-0.5 xl:gap-1.5 2xl:gap-2.5">
                <a href="{{ route('dashboard') }}" class="{{ $topItemClass(request()->routeIs('dashboard')) }}">
                    <span>Tableau de bord</span>
                </a>

                @if ($user?->can('sales.view') || $user?->can('sales.create') || $user?->can('clients.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" class="{{ $topItemClass($commercialActive) }}">
                            <span>Commercial</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 mt-2 w-56 rounded-xl bg-[#172b49] border border-white/10 shadow-xl p-1.5 space-y-1 z-50">
                            @can('sales.create')
                                <a href="{{ route('sales.create') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.create') && request('scan') !== 'camera') }}">Nouvelle vente</a>
                                <a href="{{ route('sales.create', ['scan' => 'camera']) }}" class="{{ $dropdownItemClass(request()->routeIs('sales.create') && request('scan') === 'camera') }}">Scanner (Caméra / USB)</a>
                                <a href="{{ route('cash.index') }}" class="{{ $dropdownItemClass(request()->routeIs('cash.*')) }}">Caisse (Ouverture / Clôture)</a>
                            @endcan
                            @can('sales.view')
                                <a href="{{ route('sales.index') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.index', 'sales.show')) }}">Ventes & Factures</a>
                                <a href="{{ route('quotes.index') }}" class="{{ $dropdownItemClass(request()->routeIs('quotes.*')) }}">Devis & Proforma</a>
                                <a href="{{ route('orders.index') }}" class="{{ $dropdownItemClass(request()->routeIs('orders.*')) }}">Commandes clients</a>
                            @endcan
                            @can('clients.view')
                                <a href="{{ route('clients.index') }}" class="{{ $dropdownItemClass(request()->routeIs('clients.*')) }}">Clients</a>
                                <a href="{{ route('debts.index') }}" class="{{ $dropdownItemClass(request()->routeIs('debts.*', 'payments.*')) }}">Dettes & Crédits</a>
                            @endcan
                            @if ($user?->can('clients.create') || $user?->can('sales.create'))
                                <a href="{{ route('imports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('imports.*')) }}">Importer Excel</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($user?->can('products.view') || $user?->can('categories.view') || $user?->can('stock.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" class="{{ $topItemClass($catalogActive) }}">
                            <span>Stock</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 mt-2 w-56 rounded-xl bg-[#172b49] border border-white/10 shadow-xl p-1.5 space-y-1 z-50">
                            @can('products.view')
                                <a href="{{ route('products.index') }}" class="{{ $dropdownItemClass(request()->routeIs('products.*')) }}">Produits</a>
                                <a href="{{ route('tracking.serials') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.serials*')) }}">N° Série / IMEI &amp; Garanties</a>
                                <a href="{{ route('tracking.batches') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.batches*')) }}">Lots &amp; Péremptions</a>
                                <a href="{{ route('promotions.index') }}" class="{{ $dropdownItemClass(request()->routeIs('promotions.*')) }}">Promotions</a>
                            @endcan
                            @can('categories.view')
                                <a href="{{ route('categories.index') }}" class="{{ $dropdownItemClass(request()->routeIs('categories.*')) }}">Catégories</a>
                            @endcan
                            @can('stock.view')
                                <a href="{{ route('stock.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stock.*')) }}">Mouvements & Stock</a>
                            @endcan
                            @can('stock.adjust')
                                <a href="{{ route('inventory.index') }}" class="{{ $dropdownItemClass(request()->routeIs('inventory.*')) }}">Inventaire physique</a>
                                <a href="{{ route('losses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('losses.*')) }}">Pertes & casses</a>
                                <a href="{{ route('stores.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stores.*')) }}">Multi-magasins & Transferts</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user?->can('purchases.manage') || $user?->can('suppliers.manage'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" class="{{ $topItemClass($supplyActive) }}">
                            <span>Achats</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 mt-2 w-52 rounded-xl bg-[#172b49] border border-white/10 shadow-xl p-1.5 space-y-1 z-50">
                            @can('purchases.manage')
                                <a href="{{ route('purchases.index') }}" class="{{ $dropdownItemClass(request()->routeIs('purchases.*')) }}">Achats</a>
                            @endcan
                            @can('suppliers.manage')
                                <a href="{{ route('suppliers.index') }}" class="{{ $dropdownItemClass(request()->routeIs('suppliers.*')) }}">Fournisseurs</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user?->can('expenses.view') || $user?->can('reports.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" class="{{ $topItemClass($financeActive) }}">
                            <span>Finances</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute right-0 mt-2 w-52 rounded-xl bg-[#172b49] border border-white/10 shadow-xl p-1.5 space-y-1 z-50">
                            @can('expenses.view')
                                <a href="{{ route('expenses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('expenses.*')) }}">Dépenses</a>
                            @endcan
                            @can('reports.view')
                                <a href="{{ route('reports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('reports.*')) }}">Rapports & Exports</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user?->hasRole('admin') || $user?->can('audit.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open" class="{{ $topItemClass($adminActive) }}">
                            <span class="2xl:hidden">Admin</span>
                            <span class="hidden 2xl:inline">Administration</span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute right-0 mt-2 w-56 rounded-xl bg-[#172b49] border border-white/10 shadow-xl p-1.5 space-y-1 z-50">
                            @role('admin')
                                <a href="{{ route('admin.users.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.users.*')) }}">Utilisateurs</a>
                                <a href="{{ route('admin.roles.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.roles.*')) }}">Droits d'accès</a>
                            @endrole
                            @can('audit.view')
                                <a href="{{ route('audit.index') }}" class="{{ $dropdownItemClass(request()->routeIs('audit.*')) }}">Journal d'activité</a>
                            @endcan
                            @role('admin')
                                <a href="{{ route('settings.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('settings.*')) }}">Paramètres</a>
                            @endrole
                        </div>
                    </div>
                @endif
            </div>

            {{-- Droite : Recherche globale + Alertes + CTA rapide + Compte utilisateur --}}
            <div class="flex items-center gap-2 shrink-0">
                {{-- Recherche globale --}}
                <div x-data="{
                        open: false,
                        q: '',
                        results: [],
                        async runSearch() {
                            if (this.q.trim().length < 2) { this.results = []; return; }
                            const res = await fetch(`{{ route('api.search') }}?q=${encodeURIComponent(this.q.trim())}`, { headers: { 'Accept': 'application/json' } });
                            if (res.ok) {
                                const data = await res.json();
                                this.results = data.results || [];
                            }
                        }
                     }"
                     @click.outside="open = false"
                     class="relative">
                    <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.globalSearchInput.focus())"
                            title="Recherche globale (Produits, Factures, Clients, IMEI)"
                            class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                        </svg>
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl bg-[#172b49] border border-white/10 shadow-2xl p-3 z-50 text-sm">
                        <input x-ref="globalSearchInput" type="text" x-model="q" @input.debounce.250ms="runSearch()"
                               placeholder="Produit, code-barres, facture, client, IMEI..."
                               class="w-full rounded-lg bg-[#101d35] border border-white/20 text-white placeholder-slate-400 text-xs px-3 py-2 focus:border-[#18bd8b] focus:ring-[#18bd8b]">
                        <div class="mt-2 max-h-64 overflow-y-auto space-y-1">
                            <template x-for="(item, idx) in results" :key="idx">
                                <a :href="item.url" class="block px-3 py-2 rounded-lg hover:bg-[#101d35] transition">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-white text-xs truncate" x-text="item.title"></span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#18bd8b]/20 text-[#42dfad] shrink-0" x-text="item.group"></span>
                                    </div>
                                    <div class="text-[11px] text-slate-300 truncate" x-text="item.meta"></div>
                                </a>
                            </template>
                            <div x-show="q.trim().length >= 2 && results.length === 0" class="px-2 py-3 text-center text-xs text-slate-400">
                                Aucun résultat trouvé.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Cloche de notifications automatiques --}}
                <div x-data="{
                        open: false,
                        count: 0,
                        alerts: [],
                        async load() {
                            try {
                                const res = await fetch('{{ route('api.notifications') }}', { headers: { 'Accept': 'application/json' } });
                                if (res.ok) {
                                    const data = await res.json();
                                    this.count = data.count || 0;
                                    this.alerts = data.alerts || [];
                                }
                            } catch {}
                        }
                     }"
                     x-init="load()"
                     @click.outside="open = false"
                     class="relative">
                    <button type="button" @click="open = !open; if (open) load()"
                            title="Alertes automatiques (stocks, péremptions, dettes)"
                            class="relative p-2 rounded-lg bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span x-show="count > 0" x-cloak x-text="count"
                              class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center"></span>
                    </button>
                    <div x-show="open" x-cloak
                         class="absolute right-0 mt-2 w-80 rounded-xl bg-[#172b49] border border-white/10 shadow-2xl p-3 z-50 text-xs space-y-2">
                        <div class="font-bold text-white border-b border-white/10 pb-1.5">Alertes &amp; Notifications</div>
                        <template x-for="(al, idx) in alerts" :key="idx">
                            <a :href="al.url"
                               class="block p-2.5 rounded-lg border transition hover:opacity-90"
                               :class="al.level === 'danger' ? 'bg-red-500/20 border-red-400/40 text-red-100' : 'bg-amber-500/20 border-amber-400/40 text-amber-100'"
                               x-text="al.title"></a>
                        </template>
                        <div x-show="alerts.length === 0" class="py-3 text-center text-slate-300">
                            Aucune alerte critique en cours.
                        </div>
                    </div>
                </div>

                @can('sales.create')
                    <a href="{{ route('sales.create') }}"
                       class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] text-sm font-extrabold uppercase tracking-wide transition whitespace-nowrap">
                        + Vente
                    </a>
                @endcan

                {{-- Menu Compte Desktop (badge circulaire vert avec initiale) --}}
                <div x-data="{ userOpen: false }" @click.outside="userOpen = false" class="hidden lg:block relative">
                    <button type="button" @click="userOpen = !userOpen"
                            title="{{ $user->name }}" aria-label="{{ $user->name }}"
                            class="w-9 h-9 rounded-full bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] flex items-center justify-center font-extrabold text-base shadow-sm transition ring-2 ring-white/10">
                        {{ mb_strtoupper(mb_substr($user->name ?? 'U', 0, 1)) }}
                    </button>

                    <div x-show="userOpen" x-cloak
                         class="absolute right-0 mt-2 w-60 rounded-xl bg-[#172b49] border border-white/10 shadow-xl p-2 space-y-1 z-50 text-sm">
                        <div class="px-3 py-2 border-b border-white/10 mb-1">
                            <div class="font-semibold text-white truncate">{{ $user->name }}</div>
                            <div class="text-xs text-[#aab8ca] truncate">{{ $user->email }}</div>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('profile.*')) }}">
                            Mon profil
                        </a>
                        @role('admin')
                            <a href="{{ route('settings.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('settings.*')) }}">
                                Paramètres entreprise
                            </a>
                        @endrole
                        <button type="button" data-pwa-install-btn onclick="installStockProPwa()"
                                class="w-full text-left flex items-center justify-between px-3.5 py-2 rounded-lg text-[15px] font-medium text-[#42dfad] hover:bg-[#101d35] transition">
                            <span>Installer l'application</span>
                        </button>
                        <form method="POST" action="{{ route('logout') }}" class="pt-1 border-t border-white/10">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold text-red-300 hover:bg-red-500/20 hover:text-red-200 transition">
                                Déconnexion
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Bouton Hamburger Mobile --}}
                <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Menu"
                        class="lg:hidden p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        <path x-show="mobileOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Tiroir Mobile / Tablette --}}
    <div x-show="mobileOpen" x-cloak @click.outside="mobileOpen = false"
         class="lg:hidden bg-[#172b49] text-white px-4 py-4 space-y-4 text-sm border-t border-white/10 max-h-[80vh] overflow-y-auto">
        <div class="space-y-1">
            <a href="{{ route('dashboard') }}" class="{{ $dropdownItemClass(request()->routeIs('dashboard')) }}">Tableau de bord</a>
        </div>

        @if ($user?->can('sales.view') || $user?->can('sales.create') || $user?->can('clients.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#aab8ca] font-bold px-2">Commercial</div>
                @can('sales.create')
                    <a href="{{ route('sales.create') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.create')) }}">Nouvelle vente</a>
                    <a href="{{ route('cash.index') }}" class="{{ $dropdownItemClass(request()->routeIs('cash.*')) }}">Caisse</a>
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.index') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.index', 'sales.show')) }}">Ventes & Factures</a>
                    <a href="{{ route('quotes.index') }}" class="{{ $dropdownItemClass(request()->routeIs('quotes.*')) }}">Devis & Proforma</a>
                    <a href="{{ route('orders.index') }}" class="{{ $dropdownItemClass(request()->routeIs('orders.*')) }}">Commandes clients</a>
                @endcan
                @can('clients.view')
                    <a href="{{ route('clients.index') }}" class="{{ $dropdownItemClass(request()->routeIs('clients.*')) }}">Clients</a>
                    <a href="{{ route('debts.index') }}" class="{{ $dropdownItemClass(request()->routeIs('debts.*', 'payments.*')) }}">Dettes & Crédits</a>
                @endcan
                @if ($user?->can('clients.create') || $user?->can('sales.create'))
                    <a href="{{ route('imports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('imports.*')) }}">Importer Excel</a>
                @endif
            </div>
        @endif

        @if ($user?->can('products.view') || $user?->can('categories.view') || $user?->can('stock.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#aab8ca] font-bold px-2">Catalogue & Stock</div>
                @can('products.view')
                    <a href="{{ route('products.index') }}" class="{{ $dropdownItemClass(request()->routeIs('products.*')) }}">Produits</a>
                    <a href="{{ route('tracking.serials') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.serials*')) }}">N° Série / IMEI</a>
                    <a href="{{ route('tracking.batches') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.batches*')) }}">Péremptions</a>
                    <a href="{{ route('promotions.index') }}" class="{{ $dropdownItemClass(request()->routeIs('promotions.*')) }}">Promotions</a>
                @endcan
                @can('categories.view')
                    <a href="{{ route('categories.index') }}" class="{{ $dropdownItemClass(request()->routeIs('categories.*')) }}">Catégories</a>
                @endcan
                @can('stock.view')
                    <a href="{{ route('stock.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stock.*')) }}">Mouvements & Stock</a>
                @endcan
                @can('stock.adjust')
                    <a href="{{ route('inventory.index') }}" class="{{ $dropdownItemClass(request()->routeIs('inventory.*')) }}">Inventaire physique</a>
                    <a href="{{ route('losses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('losses.*')) }}">Pertes & casses</a>
                    <a href="{{ route('stores.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stores.*')) }}">Multi-magasins</a>
                @endcan
            </div>
        @endif

        @if ($user?->can('purchases.manage') || $user?->can('suppliers.manage'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#aab8ca] font-bold px-2">Approvisionnements</div>
                @can('purchases.manage')
                    <a href="{{ route('purchases.index') }}" class="{{ $dropdownItemClass(request()->routeIs('purchases.*')) }}">Achats</a>
                @endcan
                @can('suppliers.manage')
                    <a href="{{ route('suppliers.index') }}" class="{{ $dropdownItemClass(request()->routeIs('suppliers.*')) }}">Fournisseurs</a>
                @endcan
            </div>
        @endif

        @if ($user?->can('expenses.view') || $user?->can('reports.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#aab8ca] font-bold px-2">Finances</div>
                @can('expenses.view')
                    <a href="{{ route('expenses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('expenses.*')) }}">Dépenses</a>
                @endcan
                @can('reports.view')
                    <a href="{{ route('reports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('reports.*')) }}">Rapports & Exports</a>
                @endcan
            </div>
        @endif

        @if ($user?->hasRole('admin') || $user?->can('audit.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#aab8ca] font-bold px-2">Administration</div>
                @role('admin')
                    <a href="{{ route('admin.users.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.users.*')) }}">Utilisateurs</a>
                    <a href="{{ route('admin.roles.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.roles.*')) }}">Droits d'accès</a>
                @endrole
                @can('audit.view')
                    <a href="{{ route('audit.index') }}" class="{{ $dropdownItemClass(request()->routeIs('audit.*')) }}">Journal d'activité</a>
                @endcan
                @role('admin')
                    <a href="{{ route('settings.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('settings.*')) }}">Paramètres</a>
                @endrole
            </div>
        @endif

        <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <a href="{{ route('profile.edit') }}" class="px-3 py-2 rounded-lg bg-white/10 text-white text-xs font-semibold">
                    Profil ({{ $user->name }})
                </a>
                <button type="button" data-pwa-install-btn onclick="installStockProPwa()"
                        class="px-3 py-2 rounded-lg bg-[#18bd8b] text-[#101d35] text-xs font-bold">
                    Installer l'app
                </button>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-3 py-2 rounded-lg bg-red-500/80 text-white text-xs font-semibold">
                    Déconnexion
                </button>
            </form>
        </div>
    </div>
</nav>

{{-- Barre d'accès rapide Mobile (Android / Smartphone) --}}
<nav class="lg:hidden fixed bottom-0 inset-x-0 bg-[#101d35] border-t border-white/10 text-slate-200 z-40 grid grid-cols-4 text-[11px]">
    <a href="{{ route('dashboard') }}" class="py-2.5 flex flex-col items-center justify-center {{ request()->routeIs('dashboard') ? 'text-[#18bd8b] font-bold' : '' }}">
        <span>Accueil</span>
    </a>
    @can('sales.view')
        <a href="{{ route('sales.index') }}" class="py-2.5 flex flex-col items-center justify-center {{ request()->routeIs('sales.*') ? 'text-[#18bd8b] font-bold' : '' }}">
            <span>Ventes</span>
        </a>
    @else
        <a href="{{ route('profile.edit') }}" class="py-2.5 flex flex-col items-center justify-center">
            <span>Profil</span>
        </a>
    @endcan
    @can('products.view')
        <a href="{{ route('products.index') }}" class="py-2.5 flex flex-col items-center justify-center {{ request()->routeIs('products.*', 'stock.*') ? 'text-[#18bd8b] font-bold' : '' }}">
            <span>Stock</span>
        </a>
    @else
        <a href="{{ route('dashboard') }}" class="py-2.5 flex flex-col items-center justify-center">
            <span>Espace</span>
        </a>
    @endcan
    <button type="button" @click="mobileOpen = !mobileOpen" class="py-2.5 flex flex-col items-center justify-center text-[#18bd8b] font-semibold">
        <span>Menu</span>
    </button>
</nav>
