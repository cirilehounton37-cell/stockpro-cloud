<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="max-w-full overflow-x-clip">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'STOCKPRO CLOUD') }}</title>

        @include('partials.pwa-head')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 max-w-full overflow-x-clip">
        <div x-data="{ mobileOpen: false }" class="min-h-screen flex flex-col max-w-full overflow-x-clip pb-20 lg:pb-0">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white border-b border-slate-200 shadow-sm min-w-0 max-w-full">
                    <div class="w-full py-3.5 sm:py-4 px-3 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="flex-1 w-full min-w-0 max-w-full">
                {{ $slot }}
            </main>
        </div>
        @include('partials.pwa-script')
    </body>
</html>
