@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-bold text-xl text-[#101d35] leading-tight">Tableau de bord</h2>
                <p class="text-xs text-slate-500">Indicateurs temps réel issus de la base de données</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @can('sales.create')
                    <a href="{{ route('sales.create', ['scan' => 'camera']) }}"
                       class="inline-flex items-center px-4 py-2 bg-[#101d35] hover:bg-[#172b49] text-[#42dfad] text-xs font-bold uppercase rounded-lg transition border border-[#18bd8b]/40">
                        Scanner code-barres
                    </a>
                    <a href="{{ route('sales.create') }}"
                       class="inline-flex items-center px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] text-xs font-bold uppercase rounded-lg transition">
                        + Nouvelle vente
                    </a>
                @endcan
                @can('reports.view')
                    <a href="{{ route('reports.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-[#101d35] hover:bg-[#172b49] text-white text-xs font-semibold uppercase rounded-lg transition">
                        Rapports
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-4 sm:px-6 lg:px-8 space-y-6">

            @unless ($isManager)
                <div class="p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg text-sm">
                    Ces chiffres de ventes concernent uniquement vos propres opérations.
                </div>
            @endunless

            {{-- KPI Ventes & Finances --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-[#101d35] text-white rounded-xl p-5 shadow-sm">
                    <div class="text-xs uppercase text-[#aab8ca] font-semibold">CA du jour / Semaine</div>
                    <div class="mt-2 text-2xl font-extrabold text-[#42dfad]">{{ $fmt($revenueToday) }} FCFA</div>
                    <div class="mt-1 text-xs text-[#aab8ca]">
                        {{ $salesCountToday }} vente{{ $salesCountToday > 1 ? 's' : '' }} aujourd'hui · Semaine : {{ $fmt($revenueWeek) }} FCFA
                    </div>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                    <div class="text-xs uppercase text-slate-500 font-semibold">CA du mois / Année</div>
                    <div class="mt-2 text-2xl font-extrabold text-[#101d35]">{{ $fmt($revenueMonth) }} FCFA</div>
                    <div class="mt-1 text-xs text-slate-500">
                        {{ $salesCountMonth }} vente{{ $salesCountMonth > 1 ? 's' : '' }} ce mois · Année : {{ $fmt($revenueYear) }} FCFA
                    </div>
                </div>

                @if ($isManager)
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                        <div class="text-xs uppercase text-slate-500 font-semibold">Bénéfice brut (mois)</div>
                        <div class="mt-2 text-2xl font-extrabold {{ $monthFinance['gross_profit'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $fmt($monthFinance['gross_profit']) }} FCFA
                        </div>
                        <div class="mt-1 text-xs text-slate-500">Marge sur ventes du mois</div>
                    </div>

                    <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-[#18bd8b] border border-slate-200">
                        <div class="text-xs uppercase text-slate-500 font-semibold">Bénéfice net estimé (mois)</div>
                        <div class="mt-2 text-2xl font-extrabold {{ $monthFinance['net_profit'] >= 0 ? 'text-[#18bd8b]' : 'text-red-600' }}">
                            {{ $fmt($monthFinance['net_profit']) }} FCFA
                        </div>
                        <div class="mt-1 text-xs text-slate-500">Après {{ $fmt($monthFinance['expenses_total']) }} FCFA de dépenses</div>
                    </div>
                @else
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                        <div class="text-xs uppercase text-slate-500 font-semibold">Nombre de ventes (mois)</div>
                        <div class="mt-2 text-2xl font-extrabold text-[#101d35]">{{ $salesCountMonth }}</div>
                    </div>
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                        <div class="text-xs uppercase text-slate-500 font-semibold">Clients enregistrés</div>
                        <div class="mt-2 text-2xl font-extrabold text-[#101d35]">{{ $totalClients }}</div>
                    </div>
                @endif
            </div>

            {{-- KPI Achats, Dépenses, Dettes & Stock --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                @if ($isManager)
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase">Total achats (mois)</div>
                        <div class="mt-1 text-lg font-bold text-[#101d35]">{{ $fmt($monthFinance['purchases_total']) }} FCFA</div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase">Total dépenses (mois)</div>
                        <div class="mt-1 text-lg font-bold text-red-600">{{ $fmt($monthFinance['expenses_total']) }} FCFA</div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase">Dettes clients</div>
                        <div class="mt-1 text-lg font-bold {{ $receivables > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $fmt($receivables) }} FCFA</div>
                        @if ($overdueCount > 0)
                            <a href="{{ route('debts.index') }}" class="text-[11px] font-bold text-red-600 hover:underline block">
                                ⚠ {{ $overdueCount }} en retard ({{ $fmt($overdueAmount) }} FCFA)
                            </a>
                        @endif
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase">Dettes fournisseurs</div>
                        <div class="mt-1 text-lg font-bold {{ $supplierPayables > 0 ? 'text-amber-600' : 'text-emerald-700' }}">{{ $fmt($supplierPayables) }} FCFA</div>
                        <a href="{{ route('debts.index') }}" class="text-[11px] text-slate-400 hover:underline">Voir échéances</a>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase">Valeur stock (achat)</div>
                        <div class="mt-1 text-lg font-bold text-[#101d35]">{{ $fmt($stockValueCost) }} FCFA</div>
                        <div class="text-[11px] text-slate-400">Vente : {{ $fmt($stockValueSale) }} FCFA</div>
                    </div>
                @endif
            </div>

            {{-- KPI Inventaire Produits --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                    <div class="text-xs text-slate-500 uppercase">Total produits</div>
                    <div class="mt-1 text-2xl font-extrabold text-[#101d35]">{{ $totalProducts }}</div>
                </div>
                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                    <div class="text-xs text-slate-500 uppercase">Produits en stock</div>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ $inStockCount }}</div>
                </div>
                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                    <div class="text-xs text-slate-500 uppercase">Stock faible</div>
                    <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ $lowStockCount }}</div>
                </div>
                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                    <div class="text-xs text-slate-500 uppercase">Rupture de stock</div>
                    <div class="mt-1 text-2xl font-extrabold {{ $outOfStockCount > 0 ? 'text-red-600' : 'text-slate-900' }}">{{ $outOfStockCount }}</div>
                </div>
            </div>

            {{-- Graphiques interactifs Chart.js --}}
            <div x-data="dashboardCharts()" x-init="init()" class="grid grid-cols-1 {{ $isManager ? 'lg:grid-cols-3' : '' }} gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 {{ $isManager ? 'lg:col-span-2' : '' }}">
                    <div class="flex items-center justify-between flex-wrap gap-2 mb-4">
                        <h3 class="font-bold text-[#101d35]">Évolution des ventes</h3>
                        <div class="inline-flex rounded-lg bg-slate-100 p-1 text-xs font-semibold">
                            <button type="button" @click="setSalesPeriod('day')"
                                    :class="salesPeriod === 'day' ? 'bg-[#101d35] text-white' : 'text-slate-600'"
                                    class="px-3 py-1 rounded-md transition">Jour</button>
                            <button type="button" @click="setSalesPeriod('week')"
                                    :class="salesPeriod === 'week' ? 'bg-[#101d35] text-white' : 'text-slate-600'"
                                    class="px-3 py-1 rounded-md transition">Semaine</button>
                            <button type="button" @click="setSalesPeriod('month')"
                                    :class="salesPeriod === 'month' ? 'bg-[#101d35] text-white' : 'text-slate-600'"
                                    class="px-3 py-1 rounded-md transition">Mois</button>
                        </div>
                    </div>
                    <div class="h-64"><canvas id="salesChart"></canvas></div>
                </div>

                @if ($isManager)
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <h3 class="font-bold text-[#101d35] mb-4">Achats mensuels (6 mois)</h3>
                        <div class="h-64"><canvas id="purchasesChart"></canvas></div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 lg:col-span-3">
                        <h3 class="font-bold text-[#101d35] mb-4">Bénéfices brut &amp; net estimé (6 derniers mois)</h3>
                        <div class="h-64"><canvas id="profitsChart"></canvas></div>
                    </div>
                @endif
            </div>

            {{-- Listes temps réel --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Top produits --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <h3 class="font-bold text-[#101d35] mb-3">Produits les plus vendus ce mois</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-slate-500 border-b">
                            <tr>
                                <th class="py-2">Produit</th>
                                <th class="py-2 text-right">Quantité</th>
                                <th class="py-2 text-right">CA (FCFA)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($topProducts as $p)
                                <tr>
                                    <td class="py-2 font-medium">{{ $p->designation }}</td>
                                    <td class="py-2 text-right">{{ $fmt($p->qty) }}</td>
                                    <td class="py-2 text-right font-semibold">{{ $fmt($p->revenue) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-4 text-center text-slate-500">Aucune vente ce mois-ci.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Dernières ventes --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <h3 class="font-bold text-[#101d35] mb-3">Dernières ventes</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-slate-500 border-b">
                            <tr>
                                <th class="py-2">Facture</th>
                                <th class="py-2">Client</th>
                                <th class="py-2">Date</th>
                                <th class="py-2 text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($latestSales as $s)
                                <tr>
                                    <td class="py-2 font-medium">
                                        <a href="{{ route('sales.show', $s) }}" class="text-[#101d35] hover:text-[#18bd8b] hover:underline">{{ $s->invoice_number }}</a>
                                    </td>
                                    <td class="py-2 text-slate-600">{{ $s->client->name ?? 'Comptant' }}</td>
                                    <td class="py-2 text-xs text-slate-500">{{ $s->created_at->format('d/m H:i') }}</td>
                                    <td class="py-2 text-right font-semibold">{{ $fmt($s->total_amount) }} FCFA</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-4 text-center text-slate-500">Aucune vente enregistrée.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Alertes stock faible --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <h3 class="font-bold text-amber-700 mb-3">Alertes stock faible</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-slate-500 border-b">
                            <tr>
                                <th class="py-2">Produit</th>
                                <th class="py-2 text-right">Stock actuel</th>
                                <th class="py-2 text-right">Seuil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($lowStockAlerts as $p)
                                <tr>
                                    <td class="py-2">
                                        <a href="{{ route('products.show', $p) }}" class="hover:underline font-medium">{{ $p->designation }}</a>
                                    </td>
                                    <td class="py-2 text-right font-semibold text-amber-600">{{ $p->stock_quantity }} {{ $p->unit }}</td>
                                    <td class="py-2 text-right text-slate-500">{{ $p->stock_alert }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-4 text-center text-slate-500">Aucune alerte de stock faible.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Alertes rupture --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <h3 class="font-bold text-red-700 mb-3">Alertes rupture de stock</h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-slate-500 border-b">
                            <tr>
                                <th class="py-2">Produit</th>
                                <th class="py-2 text-right">Stock</th>
                                <th class="py-2 text-right">Seuil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($outOfStockAlerts as $p)
                                <tr>
                                    <td class="py-2">
                                        <a href="{{ route('products.show', $p) }}" class="hover:underline font-medium">{{ $p->designation }}</a>
                                    </td>
                                    <td class="py-2 text-right font-bold text-red-600">{{ $p->stock_quantity }} {{ $p->unit }}</td>
                                    <td class="py-2 text-right text-slate-500">{{ $p->stock_alert }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-4 text-center text-slate-500">Aucun produit en rupture.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dashboardCharts() {
            const daily = @json($dailySeries);
            const weekly = @json($weeklySeries);
            const monthly = @json($monthlySeries);
            const isManager = @json($isManager);

            let salesChart = null;

            return {
                salesPeriod: 'day',

                init() {
                    if (typeof window.Chart === 'undefined') return;

                    const salesCtx = document.getElementById('salesChart');
                    if (salesCtx) {
                        salesChart = new window.Chart(salesCtx, {
                            type: 'bar',
                            data: {
                                labels: daily.map(d => d.label),
                                datasets: [{
                                    label: 'Ventes (FCFA)',
                                    data: daily.map(d => d.revenue),
                                    backgroundColor: '#18bd8b',
                                    borderRadius: 6,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                            }
                        });
                    }

                    if (isManager) {
                        const purchCtx = document.getElementById('purchasesChart');
                        if (purchCtx) {
                            new window.Chart(purchCtx, {
                                type: 'bar',
                                data: {
                                    labels: monthly.map(m => m.label),
                                    datasets: [{
                                        label: 'Achats (FCFA)',
                                        data: monthly.map(m => m.purchases),
                                        backgroundColor: '#101d35',
                                        borderRadius: 6,
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: { legend: { display: false } },
                                }
                            });
                        }

                        const profitCtx = document.getElementById('profitsChart');
                        if (profitCtx) {
                            new window.Chart(profitCtx, {
                                type: 'line',
                                data: {
                                    labels: monthly.map(m => m.label),
                                    datasets: [
                                        {
                                            label: 'Bénéfice brut (FCFA)',
                                            data: monthly.map(m => m.gross_profit),
                                            borderColor: '#101d35',
                                            backgroundColor: 'rgba(16, 29, 53, 0.1)',
                                            tension: 0.3,
                                        },
                                        {
                                            label: 'Bénéfice net estimé (FCFA)',
                                            data: monthly.map(m => m.net_profit),
                                            borderColor: '#18bd8b',
                                            backgroundColor: 'rgba(24, 189, 139, 0.15)',
                                            fill: true,
                                            tension: 0.3,
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                }
                            });
                        }
                    }
                },

                setSalesPeriod(period) {
                    this.salesPeriod = period;
                    if (!salesChart) return;
                    const src = period === 'week' ? weekly : (period === 'month' ? monthly : daily);
                    salesChart.data.labels = src.map(x => x.label);
                    salesChart.data.datasets[0].data = src.map(x => x.revenue);
                    salesChart.update();
                }
            };
        }
    </script>
</x-app-layout>
