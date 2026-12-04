<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
    <body class="font-sans antialiased bg-slate-50 text-slate-900 overflow-x-hidden">
        <div x-data="{ mobileOpen: false }" class="min-h-screen flex flex-col pb-16 lg:pb-0">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white border-b border-slate-200 shadow-sm">
                    <div class="w-full py-4 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="flex-1 w-full min-w-0">
                {{ $slot }}
            </main>
        </div>
        @include('partials.pwa-script')
    </body>
</html>
