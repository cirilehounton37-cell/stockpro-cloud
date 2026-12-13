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
    <body class="font-sans text-slate-900 antialiased bg-[#14213D]">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 bg-gradient-to-br from-[#0F172A] via-[#14213D] to-[#1E325C]">
            <div class="mb-4">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-white font-extrabold text-2xl tracking-tight">
                    <span class="w-10 h-10 rounded-xl bg-[#10B981] text-white flex items-center justify-center font-black text-xl shadow-lg">S</span>
                    <span>STOCKPRO <span class="text-[#10B981]">CLOUD</span></span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-2 px-6 py-6 bg-white shadow-2xl overflow-hidden rounded-2xl border border-slate-200">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-slate-300">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 hover:text-[#10B981] transition">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    <span>Retour à l'accueil</span>
                </a>
            </p>
        </div>
        @include('partials.pwa-script')
    </body>
</html>
