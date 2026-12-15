<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Rapports & Statistiques avancées" subtitle="Analyses des marges, rentabilité, prévisions de réassort et exports" icon="chart-no-axes-combined" color="#6366F1">
            @can('reports.export')
                <a href="{{ route('reports.export-pdf', ['type' => $type, 'period' => $period, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                   class="sp-btn-indigo">
                    <x-icon name="printer" class="w-4 h-4" />
                    <span>Exporter PDF</span>
                </a>
                <a href="{{ route('reports.export-excel', ['type' => $type, 'period' => $period, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                   class="sp-btn-primary">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>Exporter Excel (.xlsx)</span>
                </a>
            @endcan
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

            {{-- Sélecteur rapide de rapport --}}
            <div class="flex flex-wrap gap-2">
                @foreach ($types as $key => $label)
                    <a href="{{ route('reports.index', ['type' => $key, 'period' => $period, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ $type === $key ? 'bg-[#6366F1] text-white shadow' : 'bg-white text-slate-700 border border-slate-200 hover:border-[#6366F1]' }}">
                        <x-icon name="chart-no-axes-combined" class="w-3.5 h-3.5 {{ $type === $key ? 'text-white' : 'text-[#6366F1]' }}" />
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Filtre de période --}}
            <form method="GET" action="{{ route('reports.index') }}" class="bg-white p-4 rounded-lg shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <input type="hidden" name="type" value="{{ $type }}">
                <div>
                    <x-input-label for="period" value="Période" />
                    <select id="period" name="period" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        @foreach ($periods as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected($period === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="date_from" value="Du (si personnalisée)" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="$dateFrom" />
                </div>
                <div>
                    <x-input-label for="date_to" value="Au (si personnalisée)" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="$dateTo" />
                </div>
                <div class="md:col-span-2 flex items-center gap-3">
                    <button type="submit" class="px-5 py-2.5 bg-[#101d35] text-white text-xs font-semibold uppercase rounded-md hover:bg-[#172b49]">
                        Actualiser le rapport
                    </button>
                    <span class="text-xs text-gray-500">Du {{ \Illuminate\Support\Carbon::parse($dateFrom)->format('d/m/Y') }} au {{ \Illuminate\Support\Carbon::parse($dateTo)->format('d/m/Y') }}</span>
                </div>
            </form>

            {{-- Synthèse chiffrée --}}
            @if (!empty($report['summary']))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($report['summary'] as $label => $value)
                        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-[#18bd8b]">
                            <div class="text-xs text-gray-500 uppercase">{{ $label }}</div>
                            <div class="mt-1 text-xl font-extrabold text-[#101d35]">{{ $value }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Tableau des données --}}
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            @foreach ($report['headings'] as $heading)
                                <th class="px-4 py-3">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($report['rows'] as $row)
                            <tr class="hover:bg-gray-50">
                                @foreach ($row as $cell)
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        {{ is_int($cell) ? number_format($cell, 0, ',', ' ') : $cell }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($report['headings']) }}" class="px-4 py-8 text-center text-gray-500">
                                    Aucune donnée disponible pour cette période.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
