<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'STOCKPRO CLOUD') }}</title>

        @include('partials.pwa-head')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-[#101d35]">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 bg-gradient-to-br from-[#0b1426] via-[#101d35] to-[#172b49]">
            <div class="mb-4">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-white font-extrabold text-2xl tracking-tight">
                    <span class="w-10 h-10 rounded-xl bg-[#18bd8b] text-[#101d35] flex items-center justify-center font-black text-xl shadow-lg">S</span>
                    <span>STOCKPRO <span class="text-[#18bd8b]">CLOUD</span></span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-2 px-6 py-6 bg-white shadow-2xl overflow-hidden rounded-2xl border border-slate-200">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-[#aab8ca]">
                <a href="{{ url('/') }}" class="hover:text-[#42dfad] underline">← Retour à l'accueil</a>
            </p>
        </div>
        @include('partials.pwa-script')
    </body>
</html>
