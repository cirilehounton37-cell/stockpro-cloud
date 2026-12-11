@php
    $user = Auth::user();
    $company = $user?->company;
    $companyName = $company?->name ?: 'STOCKPRO CLOUD';
    $companyPrefs = is_array($company?->settings) ? $company->settings : [];
    $compactNav = (bool) ($companyPrefs['compact_sidebar'] ?? false);
    $logoUrl = ($company?->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($company->logo_path))
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path)
        : null;

    $commercialActive = request()->routeIs('sales.*', 'clients.*', 'debts.*', 'payments.*', 'imports.*');
    $catalogActive = request()->routeIs('products.*', 'categories.*', 'stock.*');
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
                            @endcan
                            @can('sales.view')
                                <a href="{{ route('sales.index') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.index', 'sales.show')) }}">Ventes & Factures</a>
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
                            @endcan
                            @can('categories.view')
                                <a href="{{ route('categories.index') }}" class="{{ $dropdownItemClass(request()->routeIs('categories.*')) }}">Catégories</a>
                            @endcan
                            @can('stock.view')
                                <a href="{{ route('stock.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stock.*')) }}">Mouvements & Stock</a>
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

            {{-- Droite : CTA rapide + Compte utilisateur (Desktop) + Menu (Mobile) --}}
            <div class="flex items-center gap-2 shrink-0">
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
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.index') }}" class="{{ $dropdownItemClass(request()->routeIs('sales.index', 'sales.show')) }}">Ventes & Factures</a>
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
                @endcan
                @can('categories.view')
                    <a href="{{ route('categories.index') }}" class="{{ $dropdownItemClass(request()->routeIs('categories.*')) }}">Catégories</a>
                @endcan
                @can('stock.view')
                    <a href="{{ route('stock.index') }}" class="{{ $dropdownItemClass(request()->routeIs('stock.*')) }}">Mouvements & Stock</a>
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
