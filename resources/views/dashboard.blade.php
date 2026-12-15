@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                    <x-icon name="layout-dashboard" class="w-5 h-5" />
                </span>
                <div>
                    <h2 class="font-bold text-xl text-[#14213D] leading-tight">Tableau de bord</h2>
                    <p class="text-xs text-slate-500">Indicateurs temps réel issus de la base de données</p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @can('sales.create')
                    <a href="{{ route('sales.create', ['scan' => 'camera']) }}" class="sp-btn-violet">
                        <x-icon name="scan-barcode" class="w-4 h-4" />
                        <span>Scanner code-barres</span>
                    </a>
                    <a href="{{ route('sales.create') }}" class="sp-btn-primary">
                        <x-icon name="plus-circle" class="w-4 h-4" />
                        <span>Nouvelle vente</span>
                    </a>
                @endcan
                @can('reports.view')
                    <a href="{{ route('reports.index') }}" class="sp-btn-indigo">
                        <x-icon name="chart-no-axes-combined" class="w-4 h-4" />
                        <span>Rapports</span>
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-4 sm:px-6 lg:px-8 space-y-6">

            @unless ($isManager)
                <div class="p-3.5 bg-[#2563EB]/10 border border-[#2563EB]/30 text-[#14213D] rounded-xl text-sm flex items-center gap-2.5">
                    <x-icon name="user" class="w-4 h-4 text-[#2563EB]" />
                    <span>Ces chiffres de ventes concernent uniquement vos propres opérations.</span>
                </div>
            @endunless

            {{-- KPI Ventes & Finances --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- CA Jour / Semaine (Bleu #2563EB) --}}
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 border-t-4 border-t-[#2563EB]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs uppercase text-slate-500 font-bold tracking-wide">CA du jour / Semaine</div>
                        <span class="w-9 h-9 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center shrink-0">
                            <x-icon name="trending-up" class="w-5 h-5" />
                        </span>
                    </div>
                    <div class="mt-2 text-2xl font-extrabold text-[#2563EB]">{{ $fmt($revenueToday) }} FCFA</div>
                    <div class="mt-1.5 text-xs text-slate-500">
                        {{ $salesCountToday }} vente{{ $salesCountToday > 1 ? 's' : '' }} aujourd'hui · Semaine : <strong class="text-[#14213D]">{{ $fmt($revenueWeek) }} FCFA</strong>
                    </div>
                </div>

                {{-- CA Mois / Année (Indigo #6366F1) --}}
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 border-t-4 border-t-[#6366F1]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs uppercase text-slate-500 font-bold tracking-wide">CA du mois / Année</div>
                        <span class="w-9 h-9 rounded-lg bg-[#6366F1]/10 text-[#6366F1] flex items-center justify-center shrink-0">
                            <x-icon name="shopping-cart" class="w-5 h-5" />
                        </span>
                    </div>
                    <div class="mt-2 text-2xl font-extrabold text-[#14213D]">{{ $fmt($revenueMonth) }} FCFA</div>
                    <div class="mt-1.5 text-xs text-slate-500">
                        {{ $salesCountMonth }} vente{{ $salesCountMonth > 1 ? 's' : '' }} ce mois · Année : <strong class="text-[#6366F1]">{{ $fmt($revenueYear) }} FCFA</strong>
                    </div>
                </div>

                @if ($isManager)
                    {{-- Bénéfice brut (Vert émeraude #10B981) --}}
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 border-t-4 border-t-[#10B981]">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs uppercase text-slate-500 font-bold tracking-wide">Bénéfice brut (mois)</div>
                            <span class="w-9 h-9 rounded-lg bg-[#10B981]/10 text-[#10B981] flex items-center justify-center shrink-0">
                                <x-icon name="coins" class="w-5 h-5" />
                            </span>
                        </div>
                        <div class="mt-2 text-2xl font-extrabold {{ $monthFinance['gross_profit'] >= 0 ? 'text-[#10B981]' : 'text-[#EF4444]' }}">
                            {{ $fmt($monthFinance['gross_profit']) }} FCFA
                        </div>
                        <div class="mt-1.5 text-xs text-slate-500">Marge commerciale sur ventes</div>
                    </div>

                    {{-- Bénéfice net estimé (Vert foncé #15803D) --}}
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 border-t-4 border-t-[#15803D]">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs uppercase text-slate-500 font-bold tracking-wide">Bénéfice net estimé</div>
                            <span class="w-9 h-9 rounded-lg bg-[#15803D]/10 text-[#15803D] flex items-center justify-center shrink-0">
                                <x-icon name="wallet" class="w-5 h-5" />
                            </span>
                        </div>
                        <div class="mt-2 text-2xl font-extrabold {{ $monthFinance['net_profit'] >= 0 ? 'text-[#15803D]' : 'text-[#EF4444]' }}">
                            {{ $fmt($monthFinance['net_profit']) }} FCFA
                        </div>
                        <div class="mt-1.5 text-xs text-slate-500">Après {{ $fmt($monthFinance['expenses_total']) }} FCFA de dépenses</div>
                    </div>
                @else
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 border-t-4 border-t-[#EC4899]">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs uppercase text-slate-500 font-bold">Nombre de ventes (mois)</div>
                            <span class="w-9 h-9 rounded-lg bg-[#EC4899]/10 text-[#EC4899] flex items-center justify-center"><x-icon name="receipt" class="w-5 h-5" /></span>
                        </div>
                        <div class="mt-2 text-2xl font-extrabold text-[#14213D]">{{ $salesCountMonth }}</div>
                    </div>
                    <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 border-t-4 border-t-[#06B6D4]">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs uppercase text-slate-500 font-bold">Clients enregistrés</div>
                            <span class="w-9 h-9 rounded-lg bg-[#06B6D4]/10 text-[#06B6D4] flex items-center justify-center"><x-icon name="users" class="w-5 h-5" /></span>
                        </div>
                        <div class="mt-2 text-2xl font-extrabold text-[#14213D]">{{ $totalClients }}</div>
                    </div>
                @endif
            </div>

            {{-- KPI Achats, Dépenses, Dettes & Valeur du stock --}}
            @if ($isManager)
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                    {{-- Achats (Orange #F97316) --}}
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 border-l-4 border-l-[#F97316]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 uppercase font-semibold">Total achats (mois)</span>
                            <x-icon name="truck" class="w-4 h-4 text-[#F97316]" />
                        </div>
                        <div class="mt-1.5 text-lg font-extrabold text-[#14213D]">{{ $fmt($monthFinance['purchases_total']) }} FCFA</div>
                    </div>

                    {{-- Dépenses (Rouge #EF4444) --}}
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 border-l-4 border-l-[#EF4444]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 uppercase font-semibold">Total dépenses (mois)</span>
                            <x-icon name="trending-down" class="w-4 h-4 text-[#EF4444]" />
                        </div>
                        <div class="mt-1.5 text-lg font-extrabold text-[#EF4444]">{{ $fmt($monthFinance['expenses_total']) }} FCFA</div>
                    </div>

                    {{-- Dettes clients (Rose #EC4899) --}}
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 border-l-4 border-l-[#EC4899]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 uppercase font-semibold">Dettes clients</span>
                            <x-icon name="banknote" class="w-4 h-4 text-[#EC4899]" />
                        </div>
                        <div class="mt-1.5 text-lg font-extrabold {{ $receivables > 0 ? 'text-[#EC4899]' : 'text-[#10B981]' }}">{{ $fmt($receivables) }} FCFA</div>
                        @if ($overdueCount > 0)
                            <a href="{{ route('debts.index') }}" class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[#EF4444] hover:underline">
                                <x-icon name="alert-triangle" class="w-3.5 h-3.5" />
                                <span>{{ $overdueCount }} en retard ({{ $fmt($overdueAmount) }} FCFA)</span>
                            </a>
                        @endif
                    </div>

                    {{-- Dettes fournisseurs (Jaune / Ambre #EAB308) --}}
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 border-l-4 border-l-[#EAB308]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 uppercase font-semibold">Dettes fournisseurs</span>
                            <x-icon name="factory" class="w-4 h-4 text-[#EAB308]" />
                        </div>
                        <div class="mt-1.5 text-lg font-extrabold {{ $supplierPayables > 0 ? 'text-[#D97706]' : 'text-[#10B981]' }}">{{ $fmt($supplierPayables) }} FCFA</div>
                        <a href="{{ route('debts.index') }}" class="text-[11px] text-[#2563EB] hover:underline">Voir échéances</a>
                    </div>

                    {{-- Valeur du stock (Turquoise #06B6D4) --}}
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 border-l-4 border-l-[#06B6D4]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 uppercase font-semibold">Valeur stock (achat)</span>
                            <x-icon name="warehouse" class="w-4 h-4 text-[#06B6D4]" />
                        </div>
                        <div class="mt-1.5 text-lg font-extrabold text-[#14213D]">{{ $fmt($stockValueCost) }} FCFA</div>
                        <div class="text-[11px] text-[#06B6D4] font-semibold">Vente : {{ $fmt($stockValueSale) }} FCFA</div>
                    </div>
                </div>
            @endif

            {{-- KPI Inventaire Produits --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-500 uppercase font-semibold">Total produits</div>
                        <div class="mt-1 text-2xl font-extrabold text-[#8B5CF6]">{{ $totalProducts }}</div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-[#8B5CF6]/10 text-[#8B5CF6] flex items-center justify-center"><x-icon name="package" class="w-5 h-5" /></span>
                </div>

                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-500 uppercase font-semibold">Produits en stock</div>
                        <div class="mt-1 text-2xl font-extrabold text-[#10B981]">{{ $inStockCount }}</div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-[#10B981]/10 text-[#10B981] flex items-center justify-center"><x-icon name="package-check" class="w-5 h-5" /></span>
                </div>

                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-500 uppercase font-semibold">Stock faible</div>
                        <div class="mt-1 text-2xl font-extrabold text-[#F97316]">{{ $lowStockCount }}</div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-[#F97316]/10 text-[#F97316] flex items-center justify-center"><x-icon name="alert-triangle" class="w-5 h-5" /></span>
                </div>

                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-500 uppercase font-semibold">Rupture de stock</div>
                        <div class="mt-1 text-2xl font-extrabold {{ $outOfStockCount > 0 ? 'text-[#EF4444]' : 'text-[#14213D]' }}">{{ $outOfStockCount }}</div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-[#EF4444]/10 text-[#EF4444] flex items-center justify-center"><x-icon name="package-x" class="w-5 h-5" /></span>
                </div>
            </div>

            {{-- Graphiques interactifs Chart.js multicolores --}}
            <div x-data="dashboardCharts()" class="grid grid-cols-1 {{ $isManager ? 'lg:grid-cols-3' : '' }} gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 {{ $isManager ? 'lg:col-span-2' : '' }}">
                    <div class="flex items-center justify-between flex-wrap gap-2 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center"><x-icon name="chart-no-axes-combined" class="w-4 h-4" /></span>
                            <h3 class="font-bold text-[#14213D]">Évolution des ventes</h3>
                        </div>
                        <div class="inline-flex rounded-lg bg-slate-100 p-1 text-xs font-semibold">
                            <button type="button" @click="setSalesPeriod('day')"
                                    :class="salesPeriod === 'day' ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-3 py-1 rounded-md transition">Jour</button>
                            <button type="button" @click="setSalesPeriod('week')"
                                    :class="salesPeriod === 'week' ? 'bg-[#6366F1] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-3 py-1 rounded-md transition">Semaine</button>
                            <button type="button" @click="setSalesPeriod('month')"
                                    :class="salesPeriod === 'month' ? 'bg-[#EC4899] text-white shadow-sm' : 'text-slate-600'"
                                    class="px-3 py-1 rounded-md transition">Mois</button>
                        </div>
                    </div>
                    <div class="h-64"><canvas id="salesChart"></canvas></div>
                </div>

                @if ($isManager)
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-8 h-8 rounded-lg bg-[#F97316]/10 text-[#F97316] flex items-center justify-center"><x-icon name="truck" class="w-4 h-4" /></span>
                            <h3 class="font-bold text-[#14213D]">Achats mensuels (6 mois)</h3>
                        </div>
                        <div class="h-64"><canvas id="purchasesChart"></canvas></div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 lg:col-span-3">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-8 h-8 rounded-lg bg-[#10B981]/10 text-[#10B981] flex items-center justify-center"><x-icon name="wallet" class="w-4 h-4" /></span>
                            <h3 class="font-bold text-[#14213D]">Bénéfices brut, net &amp; dépenses (6 derniers mois)</h3>
                        </div>
                        <div class="h-64"><canvas id="profitsChart"></canvas></div>
                    </div>
                @endif
            </div>

            {{-- Listes temps réel --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Top produits --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-7 h-7 rounded-lg bg-[#8B5CF6]/10 text-[#8B5CF6] flex items-center justify-center"><x-icon name="award" class="w-4 h-4" /></span>
                        <h3 class="font-bold text-[#14213D]">Produits les plus vendus ce mois</h3>
                    </div>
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
                                    <td class="py-2 font-medium text-[#14213D]">{{ $p->designation }}</td>
                                    <td class="py-2 text-right font-semibold text-[#8B5CF6]">{{ $fmt($p->qty) }}</td>
                                    <td class="py-2 text-right font-bold text-[#10B981]">{{ $fmt($p->revenue) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-4 text-center text-slate-500">Aucune vente ce mois-ci.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Dernières ventes --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-7 h-7 rounded-lg bg-[#EC4899]/10 text-[#EC4899] flex items-center justify-center"><x-icon name="receipt" class="w-4 h-4" /></span>
                        <h3 class="font-bold text-[#14213D]">Dernières ventes</h3>
                    </div>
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
                                        <a href="{{ route('sales.show', $s) }}" class="text-[#2563EB] hover:text-[#EC4899] hover:underline">{{ $s->invoice_number }}</a>
                                    </td>
                                    <td class="py-2 text-slate-600">{{ $s->client->name ?? 'Comptant' }}</td>
                                    <td class="py-2 text-xs text-slate-500">{{ $s->created_at->format('d/m H:i') }}</td>
                                    <td class="py-2 text-right font-bold text-[#14213D]">{{ $fmt($s->total_amount) }} FCFA</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-4 text-center text-slate-500">Aucune vente enregistrée.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Alertes stock faible --}}
                <div class="bg-white shadow-sm rounded-xl border border-slate-200 p-5 overflow-x-auto">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-7 h-7 rounded-lg bg-[#F97316]/10 text-[#F97316] flex items-center justify-center"><x-icon name="alert-triangle" class="w-4 h-4" /></span>
                        <h3 class="font-bold text-[#F97316]">Alertes stock faible</h3>
                    </div>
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
                                    <td class="py-2"><a href="{{ route('products.show', $p) }}" class="hover:underline font-medium">{{ $p->designation }}</a></td>
                                    <td class="py-2 text-right font-semibold text-[#F97316]">{{ $p->stock_quantity }} {{ $p->unit }}</td>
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
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-7 h-7 rounded-lg bg-[#EF4444]/10 text-[#EF4444] flex items-center justify-center"><x-icon name="alert-octagon" class="w-4 h-4" /></span>
                        <h3 class="font-bold text-[#EF4444]">Alertes rupture de stock</h3>
                    </div>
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
                                    <td class="py-2"><a href="{{ route('products.show', $p) }}" class="hover:underline font-medium">{{ $p->designation }}</a></td>
                                    <td class="py-2 text-right font-bold text-[#EF4444]">{{ $p->stock_quantity }} {{ $p->unit }}</td>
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
            const palette = ['#2563EB', '#6366F1', '#8B5CF6', '#EC4899', '#06B6D4', '#10B981', '#F97316', '#EAB308'];

            return {
                salesPeriod: 'day',

                init() {
                    if (typeof window.Chart === 'undefined') return;

                    const salesCtx = document.getElementById('salesChart');
                    if (salesCtx) {
                        window.Chart.getChart(salesCtx)?.destroy();
                        salesChart = new window.Chart(salesCtx, {
                            type: 'bar',
                            data: {
                                labels: daily.map(d => d.label),
                                datasets: [{
                                    label: 'Ventes (FCFA)',
                                    data: daily.map(d => d.revenue),
                                    backgroundColor: daily.map((_, i) => palette[i % palette.length]),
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
                            window.Chart.getChart(purchCtx)?.destroy();
                            new window.Chart(purchCtx, {
                                type: 'bar',
                                data: {
                                    labels: monthly.map(m => m.label),
                                    datasets: [{
                                        label: 'Achats (FCFA)',
                                        data: monthly.map(m => m.purchases),
                                        backgroundColor: '#F97316',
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
                            window.Chart.getChart(profitCtx)?.destroy();
                            new window.Chart(profitCtx, {
                                type: 'line',
                                data: {
                                    labels: monthly.map(m => m.label),
                                    datasets: [
                                        {
                                            label: 'Bénéfice brut (FCFA)',
                                            data: monthly.map(m => m.gross_profit),
                                            borderColor: '#6366F1',
                                            backgroundColor: 'rgba(99, 102, 241, 0.12)',
                                            tension: 0.3,
                                        },
                                        {
                                            label: 'Bénéfice net estimé (FCFA)',
                                            data: monthly.map(m => m.net_profit),
                                            borderColor: '#10B981',
                                            backgroundColor: 'rgba(16, 185, 129, 0.16)',
                                            fill: true,
                                            tension: 0.3,
                                        },
                                        {
                                            label: 'Dépenses (FCFA)',
                                            data: monthly.map(m => m.expenses),
                                            borderColor: '#EF4444',
                                            backgroundColor: 'rgba(239, 68, 68, 0.08)',
                                            borderDash: [5, 5],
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
                    const color = period === 'week' ? '#6366F1' : (period === 'month' ? '#EC4899' : null);
                    salesChart.data.labels = src.map(x => x.label);
                    salesChart.data.datasets[0].data = src.map(x => x.revenue);
                    salesChart.data.datasets[0].backgroundColor = color ? color : src.map((_, i) => palette[i % palette.length]);
                    salesChart.update();
                }
            };
        }
    </script>
</x-app-layout>
