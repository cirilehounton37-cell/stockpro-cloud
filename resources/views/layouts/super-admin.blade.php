<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Super Admin — STOCKPRO CLOUD</title>
    @include('partials.pwa-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-900">
<div x-data="{ mobileOpen: false }" class="min-h-screen flex flex-col lg:flex-row">

    {{-- Sidebar Desktop --}}
    <aside class="hidden lg:flex lg:w-64 lg:flex-col bg-[#101d35] text-white shrink-0">
        <div class="p-5 border-b border-white/10 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-[#18bd8b] text-[#101d35] flex items-center justify-center font-black text-lg">S</div>
            <div>
                <div class="font-extrabold tracking-tight text-base">STOCKPRO <span class="text-[#18bd8b]">CLOUD</span></div>
                <div class="text-[11px] text-[#aab8ca] uppercase tracking-wider">Super Administrateur</div>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 text-sm">
            <a href="{{ route('super-admin.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('super-admin.dashboard') ? 'bg-[#18bd8b] text-[#101d35] font-bold' : 'text-slate-200 hover:bg-[#172b49]' }}">
                <span>Vue globale</span>
            </a>
            <a href="{{ route('super-admin.companies.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('super-admin.companies.*') ? 'bg-[#18bd8b] text-[#101d35] font-bold' : 'text-slate-200 hover:bg-[#172b49]' }}">
                <span>Entreprises</span>
            </a>
            <a href="{{ route('super-admin.users.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('super-admin.users.*') ? 'bg-[#18bd8b] text-[#101d35] font-bold' : 'text-slate-200 hover:bg-[#172b49]' }}">
                <span>Utilisateurs</span>
            </a>
            <a href="{{ route('super-admin.audit.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('super-admin.audit.*') ? 'bg-[#18bd8b] text-[#101d35] font-bold' : 'text-slate-200 hover:bg-[#172b49]' }}">
                <span>Journal d'activité</span>
            </a>
            <a href="{{ route('super-admin.settings.edit') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('super-admin.settings.*') ? 'bg-[#18bd8b] text-[#101d35] font-bold' : 'text-slate-200 hover:bg-[#172b49]' }}">
                <span>Paramètres globaux</span>
            </a>
        </nav>

        <div class="p-4 border-t border-white/10 text-xs text-[#aab8ca] space-y-2">
            <div class="font-semibold text-white truncate">{{ Auth::user()->name }}</div>
            <div class="truncate">{{ Auth::user()->email }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full mt-2 px-3 py-2 rounded-lg bg-white/10 hover:bg-red-500/80 text-white font-semibold transition text-left">
                    Déconnexion
                </button>
            </form>
        </div>
    </aside>

    {{-- Topbar Mobile --}}
    <header class="lg:hidden bg-[#101d35] text-white px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2 font-bold">
            <span class="w-8 h-8 rounded-lg bg-[#18bd8b] text-[#101d35] flex items-center justify-center font-black">S</span>
            <span>Super Admin</span>
        </div>
        <button @click="mobileOpen = !mobileOpen" class="p-2 rounded bg-white/10">☰</button>
    </header>
    <div x-show="mobileOpen" class="lg:hidden bg-[#172b49] text-white px-4 py-3 space-y-1 text-sm">
        <a href="{{ route('super-admin.dashboard') }}" class="block py-1.5">Vue globale</a>
        <a href="{{ route('super-admin.companies.index') }}" class="block py-1.5">Entreprises</a>
        <a href="{{ route('super-admin.users.index') }}" class="block py-1.5">Utilisateurs</a>
        <a href="{{ route('super-admin.audit.index') }}" class="block py-1.5">Journal d'activité</a>
        <a href="{{ route('super-admin.settings.edit') }}" class="block py-1.5">Paramètres globaux</a>
        <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-white/10">
            @csrf
            <button type="submit" class="text-red-300 font-semibold">Déconnexion</button>
        </form>
    </div>

    {{-- Contenu principal --}}
    <div class="flex-1 flex flex-col min-w-0">
        @isset($header)
            <div class="bg-white border-b border-slate-200 px-6 py-4">
                {{ $header }}
            </div>
        @endisset

        <main class="flex-1 p-6">
            @if (session('success'))
                <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">{{ session('error') }}</div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
@include('partials.pwa-script')
</body>
</html>
