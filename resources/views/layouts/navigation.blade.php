@php
    $user = Auth::user();
    $company = $user?->company;
    $companyName = $company?->name ?: 'STOCKPRO CLOUD';
    $companyPrefs = is_array($company?->settings) ? $company->settings : [];
    $compactNav = (bool) ($companyPrefs['compact_sidebar'] ?? false);
    $tenantStorage = app(\App\Services\TenantStorageService::class);
    $logoUrl = ($company?->logo_path && $tenantStorage->mediaExists($company->logo_path))
        ? $tenantStorage->mediaUrl($company->logo_path)
        : null;

    $dashboardActive = request()->routeIs('dashboard');
    $commercialActive = request()->routeIs('sales.*', 'clients.*', 'debts.*', 'payments.*', 'imports.*', 'cash.*', 'quotes.*', 'orders.*');
    $catalogActive = request()->routeIs('products.*', 'categories.*', 'stock.*', 'inventory.*', 'losses.*', 'stores.*', 'transfers.*', 'promotions.*', 'tracking.*');
    $supplyActive = request()->routeIs('purchases.*', 'suppliers.*');
    $financeActive = request()->routeIs('expenses.*', 'reports.*');
    $adminActive = request()->routeIs('admin.*', 'audit.*', 'settings.*');

    $topItemClass = function (bool $active, string $activeRing = 'bg-white/15 text-white ring-1 ring-white/25') use ($compactNav): string {
        $pad = $compactNav
            ? 'px-1 xl:px-2.5 py-1.5 text-[11px] xl:text-sm'
            : 'px-1 xl:px-2.5 2xl:px-3 py-1.5 text-[11px] xl:text-[13.5px] 2xl:text-[15px]';
        return $active
            ? "inline-flex items-center gap-1 xl:gap-1.5 {$pad} rounded-lg font-bold shadow-sm transition whitespace-nowrap shrink-0 {$activeRing}"
            : "inline-flex items-center gap-1 xl:gap-1.5 {$pad} rounded-lg font-medium text-slate-200 hover:bg-white/10 hover:text-white transition whitespace-nowrap shrink-0";
    };

    $dropdownItemClass = fn (bool $active, string $activeClass = 'bg-white/15 text-white font-bold') => $active
        ? "flex items-center gap-2.5 px-3 py-2 rounded-lg text-[14px] transition {$activeClass}"
        : 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-[14px] font-medium text-slate-200 hover:bg-[#14213D] hover:text-white transition';
@endphp

{{-- Barre de navigation HORIZONTALE Bleu Nuit (#14213D) avec icônes Lucide multicolores --}}
<nav class="sticky top-0 z-40 w-full max-w-full bg-[#14213D] text-white border-b border-white/10 shadow-md">
    <div class="w-full max-w-full px-2.5 sm:px-4 lg:px-3 xl:px-6">
        <div class="flex items-center justify-between h-16 gap-1 xl:gap-3 min-w-0">
            {{-- Gauche : Logo & Entreprise --}}
            <a href="{{ route('dashboard') }}" class="flex items-center gap-1.5 xl:gap-2.5 min-w-0 shrink lg:shrink-0">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="w-7 h-7 xl:w-9 xl:h-9 rounded-lg object-cover bg-white p-0.5 shrink-0">
                @else
                    <span class="w-7 h-7 xl:w-9 xl:h-9 rounded-lg bg-[#10B981] text-[#14213D] flex items-center justify-center font-black text-sm xl:text-lg shrink-0 shadow-sm">
                        S
                    </span>
                @endif
                <div class="leading-tight min-w-0">
                    <div class="font-extrabold tracking-tight text-[13px] sm:text-sm lg:text-[12px] xl:text-lg text-white whitespace-nowrap truncate">
                        STOCKPRO <span class="text-[#10B981]">CLOUD</span>
                    </div>
                    <div class="text-[10px] sm:text-xs lg:text-[10px] xl:text-xs text-slate-300 truncate max-w-[85px] sm:max-w-[140px] lg:max-w-[85px] xl:max-w-[160px]" title="{{ $companyName }}">
                        {{ $companyName }}
                    </div>
                </div>
            </a>

            {{-- Centre : Liens horizontaux Desktop avec identité visuelle par module --}}
            <div class="hidden lg:flex flex-1 items-center justify-center gap-0.5 xl:gap-1.5">
                {{-- Tableau de bord : Bleu (#2563EB) --}}
                <a href="{{ route('dashboard') }}"
                   class="{{ $topItemClass($dashboardActive, 'bg-[#2563EB]/25 text-white ring-1 ring-[#2563EB]/60') }}">
                    <x-icon name="layout-dashboard" class="w-3.5 h-3.5 xl:w-4 xl:h-4 text-[#60A5FA]" />
                    <span>Tableau de bord</span>
                </a>

                {{-- Commercial : Rose (#EC4899) --}}
                @if ($user?->can('sales.view') || $user?->can('sales.create') || $user?->can('clients.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open"
                                class="{{ $topItemClass($commercialActive, 'bg-[#EC4899]/25 text-white ring-1 ring-[#EC4899]/60') }}">
                            <x-icon name="shopping-cart" class="w-3.5 h-3.5 xl:w-4 xl:h-4 text-[#F472B6]" />
                            <span>Commercial</span>
                            <x-icon name="chevron-down" class="w-3 h-3 xl:w-3.5 xl:h-3.5 text-slate-300 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="absolute left-0 mt-2 w-60 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-1.5 space-y-0.5 z-50">
                            @can('sales.create')
                                <a href="{{ route('sales.create') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.create') && request('scan') !== 'camera', 'bg-[#EC4899]/25 text-white font-bold') }}">
                                    <x-icon name="plus-circle" class="w-4 h-4 text-[#10B981]" />
                                    <span>Nouvelle vente</span>
                                </a>
                                <a href="{{ route('sales.create', ['scan' => 'camera']) }}" class="{{ $dropdownItemClass(request()->routeIs('sales.create') && request('scan') === 'camera', 'bg-[#8B5CF6]/25 text-white font-bold') }}">
                                    <x-icon name="scan-barcode" class="w-4 h-4 text-[#A78BFA]" />
                                    <span>Scanner (Caméra / USB)</span>
                                </a>
                                <a href="{{ route('cash.index') }}" class="{{ $dropdownItemClass(request()->routeIs('cash.*'), 'bg-[#EC4899]/25 text-white font-bold') }}">
                                    <x-icon name="credit-card" class="w-4 h-4 text-[#F472B6]" />
                                    <span>Caisse (Ouverture / Z)</span>
                                </a>
                            @endcan
                            @can('sales.view')
                                <a href="{{ route('sales.index') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.index', 'sales.show'), 'bg-[#EC4899]/25 text-white font-bold') }}">
                                    <x-icon name="receipt" class="w-4 h-4 text-[#F472B6]" />
                                    <span>Ventes &amp; Factures</span>
                                </a>
                                <a href="{{ route('quotes.index') }}" class="{{ $dropdownItemClass(request()->routeIs('quotes.*'), 'bg-[#6366F1]/25 text-white font-bold') }}">
                                    <x-icon name="file-text" class="w-4 h-4 text-[#818CF8]" />
                                    <span>Devis &amp; Proforma</span>
                                </a>
                                <a href="{{ route('orders.index') }}" class="{{ $dropdownItemClass(request()->routeIs('orders.*'), 'bg-[#EC4899]/25 text-white font-bold') }}">
                                    <x-icon name="clipboard-list" class="w-4 h-4 text-[#F472B6]" />
                                    <span>Commandes clients</span>
                                </a>
                            @endcan
                            @can('clients.view')
                                <a href="{{ route('clients.index') }}" class="{{ $dropdownItemClass(request()->routeIs('clients.*'), 'bg-[#06B6D4]/25 text-white font-bold') }}">
                                    <x-icon name="users" class="w-4 h-4 text-[#22D3EE]" />
                                    <span>Clients</span>
                                </a>
                                <a href="{{ route('debts.index') }}" class="{{ $dropdownItemClass(request()->routeIs('debts.*', 'payments.*'), 'bg-[#EF4444]/25 text-white font-bold') }}">
                                    <x-icon name="banknote" class="w-4 h-4 text-[#F87171]" />
                                    <span>Dettes &amp; Crédits</span>
                                </a>
                            @endcan
                            @if ($user?->can('clients.create') || $user?->can('sales.create'))
                                <a href="{{ route('imports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('imports.*'), 'bg-[#10B981]/25 text-white font-bold') }}">
                                    <x-icon name="file-spreadsheet" class="w-4 h-4 text-[#34D399]" />
                                    <span>Importer Excel</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Produits & Stock : Turquoise (#06B6D4) & Violet (#8B5CF6) --}}
                @if ($user?->can('products.view') || $user?->can('categories.view') || $user?->can('stock.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open"
                                class="{{ $topItemClass($catalogActive, 'bg-[#06B6D4]/25 text-white ring-1 ring-[#06B6D4]/60') }}">
                            <x-icon name="warehouse" class="w-3.5 h-3.5 xl:w-4 xl:h-4 text-[#22D3EE]" />
                            <span>Stock</span>
                            <x-icon name="chevron-down" class="w-3 h-3 xl:w-3.5 xl:h-3.5 text-slate-300 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="absolute left-0 mt-2 w-60 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-1.5 space-y-0.5 z-50">
                            @can('products.view')
                                <a href="{{ route('products.index') }}" class="{{ $dropdownItemClass(request()->routeIs('products.*'), 'bg-[#8B5CF6]/25 text-white font-bold') }}">
                                    <x-icon name="package" class="w-4 h-4 text-[#A78BFA]" />
                                    <span>Produits</span>
                                </a>
                                <a href="{{ route('tracking.serials') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.serials*'), 'bg-[#8B5CF6]/25 text-white font-bold') }}">
                                    <x-icon name="smartphone" class="w-4 h-4 text-[#A78BFA]" />
                                    <span>N° Série / IMEI &amp; Garanties</span>
                                </a>
                                <a href="{{ route('tracking.batches') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.batches*'), 'bg-[#F97316]/25 text-white font-bold') }}">
                                    <x-icon name="calendar" class="w-4 h-4 text-[#FB923C]" />
                                    <span>Lots &amp; Péremptions</span>
                                </a>
                                <a href="{{ route('promotions.index') }}" class="{{ $dropdownItemClass(request()->routeIs('promotions.*'), 'bg-[#EC4899]/25 text-white font-bold') }}">
                                    <x-icon name="badge-percent" class="w-4 h-4 text-[#F472B6]" />
                                    <span>Promotions</span>
                                </a>
                            @endcan
                            @can('categories.view')
                                <a href="{{ route('categories.index') }}" class="{{ $dropdownItemClass(request()->routeIs('categories.*'), 'bg-[#8B5CF6]/25 text-white font-bold') }}">
                                    <x-icon name="tags" class="w-4 h-4 text-[#A78BFA]" />
                                    <span>Catégories</span>
                                </a>
                            @endcan
                            @can('stock.view')
                                <a href="{{ route('stock.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stock.*'), 'bg-[#06B6D4]/25 text-white font-bold') }}">
                                    <x-icon name="arrow-left-right" class="w-4 h-4 text-[#22D3EE]" />
                                    <span>Mouvements &amp; Stock</span>
                                </a>
                            @endcan
                            @can('stock.adjust')
                                <a href="{{ route('inventory.index') }}" class="{{ $dropdownItemClass(request()->routeIs('inventory.*'), 'bg-[#06B6D4]/25 text-white font-bold') }}">
                                    <x-icon name="clipboard-list" class="w-4 h-4 text-[#22D3EE]" />
                                    <span>Inventaire physique</span>
                                </a>
                                <a href="{{ route('losses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('losses.*'), 'bg-[#EF4444]/25 text-white font-bold') }}">
                                    <x-icon name="alert-triangle" class="w-4 h-4 text-[#F87171]" />
                                    <span>Pertes &amp; casses</span>
                                </a>
                                <a href="{{ route('stores.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stores.*'), 'bg-[#06B6D4]/25 text-white font-bold') }}">
                                    <x-icon name="store" class="w-4 h-4 text-[#22D3EE]" />
                                    <span>Multi-magasins &amp; Transferts</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endif

                {{-- Achats : Orange (#F97316) & Ambre (#EAB308) --}}
                @if ($user?->can('purchases.manage') || $user?->can('suppliers.manage'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open"
                                class="{{ $topItemClass($supplyActive, 'bg-[#F97316]/25 text-white ring-1 ring-[#F97316]/60') }}">
                            <x-icon name="truck" class="w-3.5 h-3.5 xl:w-4 xl:h-4 text-[#FB923C]" />
                            <span>Achats</span>
                            <x-icon name="chevron-down" class="w-3 h-3 xl:w-3.5 xl:h-3.5 text-slate-300 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="absolute left-0 mt-2 w-52 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-1.5 space-y-0.5 z-50">
                            @can('purchases.manage')
                                <a href="{{ route('purchases.index') }}" class="{{ $dropdownItemClass(request()->routeIs('purchases.*'), 'bg-[#F97316]/25 text-white font-bold') }}">
                                    <x-icon name="truck" class="w-4 h-4 text-[#FB923C]" />
                                    <span>Achats &amp; Commandes</span>
                                </a>
                            @endcan
                            @can('suppliers.manage')
                                <a href="{{ route('suppliers.index') }}" class="{{ $dropdownItemClass(request()->routeIs('suppliers.*'), 'bg-[#EAB308]/25 text-white font-bold') }}">
                                    <x-icon name="factory" class="w-4 h-4 text-[#FACC15]" />
                                    <span>Fournisseurs</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endif

                {{-- Finances : Vert foncé (#15803D / #10B981) & Rapports Indigo (#6366F1) --}}
                @if ($user?->can('expenses.view') || $user?->can('reports.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open"
                                class="{{ $topItemClass($financeActive, 'bg-[#15803D]/35 text-white ring-1 ring-[#10B981]/60') }}">
                            <x-icon name="wallet" class="w-3.5 h-3.5 xl:w-4 xl:h-4 text-[#34D399]" />
                            <span>Finances</span>
                            <x-icon name="chevron-down" class="w-3 h-3 xl:w-3.5 xl:h-3.5 text-slate-300 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="absolute right-0 mt-2 w-56 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-1.5 space-y-0.5 z-50">
                            @can('expenses.view')
                                <a href="{{ route('expenses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('expenses.*'), 'bg-[#15803D]/35 text-white font-bold') }}">
                                    <x-icon name="wallet" class="w-4 h-4 text-[#34D399]" />
                                    <span>Dépenses</span>
                                </a>
                            @endcan
                            @can('reports.view')
                                <a href="{{ route('reports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('reports.*'), 'bg-[#6366F1]/25 text-white font-bold') }}">
                                    <x-icon name="chart-no-axes-combined" class="w-4 h-4 text-[#818CF8]" />
                                    <span>Rapports &amp; Exports</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endif

                {{-- Administration : Gris ardoise (#64748B) --}}
                @if ($user?->hasRole('admin') || $user?->can('audit.view'))
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                        <button type="button" @click="open = !open"
                                class="{{ $topItemClass($adminActive, 'bg-[#64748B]/35 text-white ring-1 ring-slate-400/60') }}">
                            <x-icon name="shield-check" class="w-3.5 h-3.5 xl:w-4 xl:h-4 text-slate-300" />
                            <span class="2xl:hidden">Admin</span>
                            <span class="hidden 2xl:inline">Administration</span>
                            <x-icon name="chevron-down" class="w-3 h-3 xl:w-3.5 xl:h-3.5 text-slate-300 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="absolute right-0 mt-2 w-56 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-1.5 space-y-0.5 z-50">
                            @role('admin')
                                <a href="{{ route('admin.users.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.users.*'), 'bg-[#64748B]/35 text-white font-bold') }}">
                                    <x-icon name="users" class="w-4 h-4 text-slate-300" />
                                    <span>Employés &amp; Utilisateurs</span>
                                </a>
                                <a href="{{ route('admin.roles.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.roles.*'), 'bg-[#64748B]/35 text-white font-bold') }}">
                                    <x-icon name="shield" class="w-4 h-4 text-slate-300" />
                                    <span>Droits d'accès</span>
                                </a>
                            @endrole
                            @can('audit.view')
                                <a href="{{ route('audit.index') }}" class="{{ $dropdownItemClass(request()->routeIs('audit.*'), 'bg-[#64748B]/35 text-white font-bold') }}">
                                    <x-icon name="history" class="w-4 h-4 text-slate-300" />
                                    <span>Journal d'activité</span>
                                </a>
                            @endcan
                            @role('admin')
                                <a href="{{ route('settings.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('settings.*'), 'bg-[#64748B]/35 text-white font-bold') }}">
                                    <x-icon name="settings" class="w-4 h-4 text-slate-300" />
                                    <span>Paramètres</span>
                                </a>
                            @endrole
                        </div>
                    </div>
                @endif
            </div>

            {{-- Droite : Recherche globale + Alertes Jaune + CTA rapide + Compte utilisateur --}}
            <div class="flex items-center gap-1 sm:gap-2 lg:gap-1 xl:gap-2 shrink-0">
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
                            class="p-1.5 sm:p-2 lg:p-1.5 xl:p-2 rounded-lg bg-white/10 hover:bg-[#2563EB]/30 text-slate-200 hover:text-white transition">
                        <x-icon name="search" class="w-4 h-4 text-[#60A5FA]" />
                    </button>
                    <div x-show="open" x-cloak
                         class="fixed inset-x-3 top-[68px] sm:inset-x-auto sm:top-auto sm:absolute sm:right-0 sm:mt-2 sm:w-96 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-3 z-50 text-sm">
                        <input x-ref="globalSearchInput" type="text" x-model="q" @input.debounce.250ms="runSearch()"
                               placeholder="Produit, code-barres, facture, client, IMEI..."
                               class="w-full rounded-lg bg-[#14213D] border border-white/20 text-white placeholder-slate-400 text-xs px-3 py-2 focus:border-[#10B981] focus:ring-[#10B981]">
                        <div class="mt-2 max-h-64 overflow-y-auto space-y-1">
                            <template x-for="(item, idx) in results" :key="idx">
                                <a :href="item.url" class="block px-3 py-2 rounded-lg hover:bg-[#14213D] transition">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-white text-xs truncate" x-text="item.title"></span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#2563EB]/30 text-[#93C5FD] shrink-0" x-text="item.group"></span>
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

                {{-- Cloche de notifications automatiques : Jaune (#EAB308) --}}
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
                            class="relative p-1.5 sm:p-2 lg:p-1.5 xl:p-2 rounded-lg bg-white/10 hover:bg-[#EAB308]/25 text-[#FACC15] transition">
                        <x-icon name="bell" class="w-4 h-4 text-[#FACC15]" />
                        <span x-show="count > 0" x-cloak x-text="count"
                              class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#EF4444] text-white text-[10px] font-bold flex items-center justify-center shadow"></span>
                    </button>
                    <div x-show="open" x-cloak
                         class="fixed inset-x-3 top-[68px] sm:inset-x-auto sm:top-auto sm:absolute sm:right-0 sm:mt-2 sm:w-80 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-3 z-50 text-xs space-y-2">
                        <div class="flex items-center gap-2 font-bold text-white border-b border-white/10 pb-1.5">
                            <x-icon name="bell" class="w-4 h-4 text-[#EAB308]" />
                            <span>Alertes &amp; Notifications</span>
                        </div>
                        <template x-for="(al, idx) in alerts" :key="idx">
                            <a :href="al.url"
                               class="block p-2.5 rounded-lg border transition hover:opacity-90"
                               :class="al.level === 'danger' ? 'bg-[#EF4444]/20 border-[#EF4444]/50 text-red-100' : 'bg-[#EAB308]/20 border-[#EAB308]/50 text-amber-100'"
                               x-text="al.title"></a>
                        </template>
                        <div x-show="alerts.length === 0" class="py-3 text-center text-slate-300">
                            Aucune alerte critique en cours.
                        </div>
                    </div>
                </div>

                @can('sales.create')
                    <a href="{{ route('sales.create') }}"
                       class="inline-flex items-center gap-1 xl:gap-1.5 px-2 lg:px-2 xl:px-3 py-1.5 rounded-lg bg-[#10B981] hover:bg-[#059669] text-white text-[11px] sm:text-xs lg:text-[11px] xl:text-xs 2xl:text-sm font-bold uppercase tracking-wide transition whitespace-nowrap shadow-sm">
                        <x-icon name="plus-circle" class="w-3.5 h-3.5 xl:w-4 xl:h-4" />
                        <span>Vente</span>
                    </a>
                @endcan

                {{-- Menu Compte Desktop --}}
                <div x-data="{ userOpen: false }" @click.outside="userOpen = false" class="hidden lg:block relative">
                    <button type="button" @click="userOpen = !userOpen"
                            title="{{ $user->name }}" aria-label="{{ $user->name }}"
                            class="w-8 h-8 xl:w-9 xl:h-9 rounded-full bg-[#10B981] hover:bg-[#059669] text-white flex items-center justify-center font-extrabold text-sm xl:text-base shadow-sm transition ring-2 ring-white/15">
                        {{ mb_strtoupper(mb_substr($user->name ?? 'U', 0, 1)) }}
                    </button>

                    <div x-show="userOpen" x-cloak
                         class="absolute right-0 mt-2 w-60 rounded-xl bg-[#1C2E52] border border-white/10 shadow-2xl p-2 space-y-1 z-50 text-sm">
                        <div class="px-3 py-2 border-b border-white/10 mb-1">
                            <div class="font-semibold text-white truncate">{{ $user->name }}</div>
                            <div class="text-xs text-slate-300 truncate">{{ $user->email }}</div>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('profile.*')) }}">
                            <x-icon name="user" class="w-4 h-4 text-[#60A5FA]" />
                            <span>Mon profil</span>
                        </a>
                        @role('admin')
                            <a href="{{ route('settings.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('settings.*')) }}">
                                <x-icon name="settings" class="w-4 h-4 text-slate-300" />
                                <span>Paramètres entreprise</span>
                            </a>
                        @endrole
                        <button type="button" data-pwa-install-btn onclick="installStockProPwa()"
                                class="w-full text-left flex items-center gap-2.5 px-3 py-2 rounded-lg text-[14px] font-medium text-[#34D399] hover:bg-[#14213D] transition">
                            <x-icon name="download" class="w-4 h-4" />
                            <span>Installer l'application</span>
                        </button>
                        <form method="POST" action="{{ route('logout') }}" class="pt-1 border-t border-white/10">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-semibold text-red-300 hover:bg-red-500/20 hover:text-red-200 transition">
                                <x-icon name="log-out" class="w-4 h-4" />
                                <span>Déconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Bouton Hamburger Mobile --}}
                <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Menu"
                        class="lg:hidden p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white">
                    <span x-show="!mobileOpen"><x-icon name="menu" class="w-5 h-5" /></span>
                    <span x-show="mobileOpen" x-cloak><x-icon name="x" class="w-5 h-5" /></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Tiroir Mobile / Tablette --}}
    <div x-show="mobileOpen" x-cloak @click.outside="mobileOpen = false"
         class="lg:hidden bg-[#1C2E52] text-white px-4 py-4 space-y-4 text-sm border-t border-white/10 max-h-[calc(100dvh-8.5rem)] overflow-y-auto overscroll-contain">
        <div class="space-y-1">
            <a href="{{ route('dashboard') }}" class="{{ $dropdownItemClass($dashboardActive, 'bg-[#2563EB]/30 text-white font-bold') }}">
                <x-icon name="layout-dashboard" class="w-4 h-4 text-[#60A5FA]" />
                <span>Tableau de bord</span>
            </a>
        </div>

        @if ($user?->can('sales.view') || $user?->can('sales.create') || $user?->can('clients.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#F472B6] font-bold px-2">Commercial</div>
                @can('sales.create')
                    <a href="{{ route('sales.create') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.create')) }}">
                        <x-icon name="plus-circle" class="w-4 h-4 text-[#10B981]" /><span>Nouvelle vente</span>
                    </a>
                    <a href="{{ route('sales.create', ['scan' => 'camera']) }}" class="{{ $dropdownItemClass(false) }}">
                        <x-icon name="scan-barcode" class="w-4 h-4 text-[#A78BFA]" /><span>Scanner code-barres</span>
                    </a>
                    <a href="{{ route('cash.index') }}" class="{{ $dropdownItemClass(request()->routeIs('cash.*')) }}">
                        <x-icon name="credit-card" class="w-4 h-4 text-[#F472B6]" /><span>Caisse</span>
                    </a>
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.index') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.index', 'sales.show')) }}">
                        <x-icon name="receipt" class="w-4 h-4 text-[#F472B6]" /><span>Ventes &amp; Factures</span>
                    </a>
                    <a href="{{ route('quotes.index') }}" class="{{ $dropdownItemClass(request()->routeIs('quotes.*')) }}">
                        <x-icon name="file-text" class="w-4 h-4 text-[#818CF8]" /><span>Devis &amp; Proforma</span>
                    </a>
                    <a href="{{ route('orders.index') }}" class="{{ $dropdownItemClass(request()->routeIs('orders.*')) }}">
                        <x-icon name="clipboard-list" class="w-4 h-4 text-[#F472B6]" /><span>Commandes clients</span>
                    </a>
                @endcan
                @can('clients.view')
                    <a href="{{ route('clients.index') }}" class="{{ $dropdownItemClass(request()->routeIs('clients.*')) }}">
                        <x-icon name="users" class="w-4 h-4 text-[#22D3EE]" /><span>Clients</span>
                    </a>
                    <a href="{{ route('debts.index') }}" class="{{ $dropdownItemClass(request()->routeIs('debts.*', 'payments.*')) }}">
                        <x-icon name="banknote" class="w-4 h-4 text-[#F87171]" /><span>Dettes &amp; Crédits</span>
                    </a>
                @endcan
                @if ($user?->can('clients.create') || $user?->can('sales.create'))
                    <a href="{{ route('imports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('imports.*')) }}">
                        <x-icon name="file-spreadsheet" class="w-4 h-4 text-[#34D399]" /><span>Importer Excel</span>
                    </a>
                @endif
            </div>
        @endif

        @if ($user?->can('products.view') || $user?->can('categories.view') || $user?->can('stock.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#22D3EE] font-bold px-2">Produits &amp; Stock</div>
                @can('products.view')
                    <a href="{{ route('products.index') }}" class="{{ $dropdownItemClass(request()->routeIs('products.*')) }}">
                        <x-icon name="package" class="w-4 h-4 text-[#A78BFA]" /><span>Produits</span>
                    </a>
                    <a href="{{ route('tracking.serials') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.serials*')) }}">
                        <x-icon name="smartphone" class="w-4 h-4 text-[#A78BFA]" /><span>N° Série / IMEI</span>
                    </a>
                    <a href="{{ route('tracking.batches') }}" class="{{ $dropdownItemClass(request()->routeIs('tracking.batches*')) }}">
                        <x-icon name="calendar" class="w-4 h-4 text-[#FB923C]" /><span>Péremptions</span>
                    </a>
                    <a href="{{ route('promotions.index') }}" class="{{ $dropdownItemClass(request()->routeIs('promotions.*')) }}">
                        <x-icon name="badge-percent" class="w-4 h-4 text-[#F472B6]" /><span>Promotions</span>
                    </a>
                @endcan
                @can('categories.view')
                    <a href="{{ route('categories.index') }}" class="{{ $dropdownItemClass(request()->routeIs('categories.*')) }}">
                        <x-icon name="tags" class="w-4 h-4 text-[#A78BFA]" /><span>Catégories</span>
                    </a>
                @endcan
                @can('stock.view')
                    <a href="{{ route('stock.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stock.*')) }}">
                        <x-icon name="arrow-left-right" class="w-4 h-4 text-[#22D3EE]" /><span>Mouvements &amp; Stock</span>
                    </a>
                @endcan
                @can('stock.adjust')
                    <a href="{{ route('inventory.index') }}" class="{{ $dropdownItemClass(request()->routeIs('inventory.*')) }}">
                        <x-icon name="clipboard-list" class="w-4 h-4 text-[#22D3EE]" /><span>Inventaire physique</span>
                    </a>
                    <a href="{{ route('losses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('losses.*')) }}">
                        <x-icon name="alert-triangle" class="w-4 h-4 text-[#F87171]" /><span>Pertes &amp; casses</span>
                    </a>
                    <a href="{{ route('stores.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stores.*')) }}">
                        <x-icon name="store" class="w-4 h-4 text-[#22D3EE]" /><span>Multi-magasins</span>
                    </a>
                @endcan
            </div>
        @endif

        @if ($user?->can('purchases.manage') || $user?->can('suppliers.manage'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#FB923C] font-bold px-2">Approvisionnements</div>
                @can('purchases.manage')
                    <a href="{{ route('purchases.index') }}" class="{{ $dropdownItemClass(request()->routeIs('purchases.*')) }}">
                        <x-icon name="truck" class="w-4 h-4 text-[#FB923C]" /><span>Achats</span>
                    </a>
                @endcan
                @can('suppliers.manage')
                    <a href="{{ route('suppliers.index') }}" class="{{ $dropdownItemClass(request()->routeIs('suppliers.*')) }}">
                        <x-icon name="factory" class="w-4 h-4 text-[#FACC15]" /><span>Fournisseurs</span>
                    </a>
                @endcan
            </div>
        @endif

        @if ($user?->can('expenses.view') || $user?->can('reports.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-[#34D399] font-bold px-2">Finances &amp; Rapports</div>
                @can('expenses.view')
                    <a href="{{ route('expenses.index') }}" class="{{ $dropdownItemClass(request()->routeIs('expenses.*')) }}">
                        <x-icon name="wallet" class="w-4 h-4 text-[#34D399]" /><span>Dépenses</span>
                    </a>
                @endcan
                @can('reports.view')
                    <a href="{{ route('reports.index') }}" class="{{ $dropdownItemClass(request()->routeIs('reports.*')) }}">
                        <x-icon name="chart-no-axes-combined" class="w-4 h-4 text-[#818CF8]" /><span>Rapports &amp; Exports</span>
                    </a>
                @endcan
            </div>
        @endif

        @if ($user?->hasRole('admin') || $user?->can('audit.view'))
            <div class="space-y-1">
                <div class="text-[11px] uppercase tracking-wider text-slate-300 font-bold px-2">Administration</div>
                @role('admin')
                    <a href="{{ route('admin.users.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.users.*')) }}">
                        <x-icon name="users" class="w-4 h-4 text-slate-300" /><span>Utilisateurs</span>
                    </a>
                    <a href="{{ route('admin.roles.index') }}" class="{{ $dropdownItemClass(request()->routeIs('admin.roles.*')) }}">
                        <x-icon name="shield" class="w-4 h-4 text-slate-300" /><span>Droits d'accès</span>
                    </a>
                @endrole
                @can('audit.view')
                    <a href="{{ route('audit.index') }}" class="{{ $dropdownItemClass(request()->routeIs('audit.*')) }}">
                        <x-icon name="history" class="w-4 h-4 text-slate-300" /><span>Journal d'activité</span>
                    </a>
                @endcan
                @role('admin')
                    <a href="{{ route('settings.edit') }}" class="{{ $dropdownItemClass(request()->routeIs('settings.*')) }}">
                        <x-icon name="settings" class="w-4 h-4 text-slate-300" /><span>Paramètres</span>
                    </a>
                @endrole
            </div>
        @endif

        <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white/10 text-white text-xs font-semibold">
                    <x-icon name="user" class="w-3.5 h-3.5" />
                    <span>Profil ({{ $user->name }})</span>
                </a>
                <button type="button" data-pwa-install-btn onclick="installStockProPwa()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#10B981] text-white text-xs font-bold">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Installer</span>
                </button>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#EF4444]/85 text-white text-xs font-semibold">
                    <x-icon name="log-out" class="w-3.5 h-3.5" />
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
    </div>
</nav>

{{-- Barre d'accès rapide Mobile (Android / iPhone) --}}
<nav class="lg:hidden fixed bottom-0 inset-x-0 bg-[#14213D]/95 backdrop-blur-sm border-t border-white/10 text-slate-200 z-40 grid grid-cols-4 text-[11px] pb-[env(safe-area-inset-bottom)]">
    <a href="{{ route('dashboard') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ $dashboardActive ? 'text-[#60A5FA] font-bold' : '' }}">
        <x-icon name="layout-dashboard" class="w-4 h-4 {{ $dashboardActive ? 'text-[#2563EB]' : 'text-slate-400' }}" />
        <span>Accueil</span>
    </a>
    @can('sales.view')
        <a href="{{ route('sales.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('sales.*') ? 'text-[#F472B6] font-bold' : '' }}">
            <x-icon name="shopping-cart" class="w-4 h-4 {{ request()->routeIs('sales.*') ? 'text-[#EC4899]' : 'text-slate-400' }}" />
            <span>Ventes</span>
        </a>
    @else
        <a href="{{ route('profile.edit') }}" class="py-2 flex flex-col items-center justify-center gap-0.5">
            <x-icon name="user" class="w-4 h-4 text-slate-400" />
            <span>Profil</span>
        </a>
    @endcan
    @can('products.view')
        <a href="{{ route('products.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('products.*', 'stock.*') ? 'text-[#22D3EE] font-bold' : '' }}">
            <x-icon name="warehouse" class="w-4 h-4 {{ request()->routeIs('products.*', 'stock.*') ? 'text-[#06B6D4]' : 'text-slate-400' }}" />
            <span>Stock</span>
        </a>
    @else
        <a href="{{ route('dashboard') }}" class="py-2 flex flex-col items-center justify-center gap-0.5">
            <x-icon name="layout-dashboard" class="w-4 h-4 text-slate-400" />
            <span>Espace</span>
        </a>
    @endcan
    <button type="button" @click="mobileOpen = !mobileOpen" class="py-2 flex flex-col items-center justify-center gap-0.5 text-[#10B981] font-semibold">
        <x-icon name="menu" class="w-4 h-4 text-[#10B981]" />
        <span>Menu</span>
    </button>
</nav>
