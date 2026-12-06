<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\FinanceService;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(FinanceService $finance): View
    {
        $user = Auth::user();
        $companyId = TenantContext::id();
        $isManager = $user->can('dashboard.full');

        $today = Carbon::today();
        $now = Carbon::now();
        $weekStart = Carbon::now()->startOfWeek();
        $monthStart = Carbon::now()->startOfMonth();
        $yearStart = Carbon::now()->startOfYear();

        $baseSales = fn () => Sale::where('status', 'completed')
            ->when(! $isManager, fn ($q) => $q->where('user_id', $user->id));

        // 1. Chiffre d'affaires & ventes
        $revenueToday = (int) $baseSales()->where('created_at', '>=', $today)->sum('total_amount');
        $revenueWeek = (int) $baseSales()->where('created_at', '>=', $weekStart)->sum('total_amount');
        $revenueMonth = (int) $baseSales()->where('created_at', '>=', $monthStart)->sum('total_amount');
        $revenueYear = (int) $baseSales()->where('created_at', '>=', $yearStart)->sum('total_amount');
        $salesCountToday = (int) $baseSales()->where('created_at', '>=', $today)->count();
        $salesCountWeek = (int) $baseSales()->where('created_at', '>=', $weekStart)->count();
        $salesCountMonth = (int) $baseSales()->where('created_at', '>=', $monthStart)->count();
        $salesCountYear = (int) $baseSales()->where('created_at', '>=', $yearStart)->count();

        // 2. Produits & Stocks
        $totalProducts = Product::count();
        $inStockCount = Product::where('stock_quantity', '>', 0)->count();
        $lowStockCount = Product::where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'stock_alert')
            ->count();
        $outOfStockCount = Product::where('stock_quantity', '<=', 0)->count();

        $stockValueCost = (int) Product::where('stock_quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(stock_quantity * purchase_price), 0) as v')
            ->value('v');
        $stockValueSale = (int) Product::where('stock_quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(stock_quantity * sale_price), 0) as v')
            ->value('v');

        // 3. Clients & Finances (réservés aux rôles avec permission dashboard.full)
        $totalClients = Client::count();
        $monthFinance = $isManager ? $finance->summary($monthStart, $now) : null;
        $todayFinance = $isManager ? $finance->summary($today, $now) : null;
        $receivables = $isManager ? $finance->totalClientReceivables() : null;
        $supplierPayables = $isManager ? $finance->totalSupplierPayables() : null;

        // 4. Séries graphiques réelles (jour: 7j, semaine: 8 sem., mois: 6 mois)
        $dailySeries = collect(range(6, 0))->map(function ($i) use ($baseSales) {
            $d = Carbon::today()->subDays($i);

            return [
                'label'   => $d->format('d/m'),
                'revenue' => (int) $baseSales()->whereBetween('created_at', [$d->copy()->startOfDay(), $d->copy()->endOfDay()])->sum('total_amount'),
            ];
        })->values();

        $weeklySeries = collect(range(7, 0))->map(function ($i) use ($baseSales) {
            $start = Carbon::now()->startOfWeek()->subWeeks($i);
            $end = $start->copy()->endOfWeek();

            return [
                'label'   => 'S' . $start->isoWeek(),
                'revenue' => (int) $baseSales()->whereBetween('created_at', [$start, $end])->sum('total_amount'),
            ];
        })->values();

        $monthlySeries = collect(range(5, 0))->map(function ($i) use ($baseSales, $isManager, $finance) {
            $start = Carbon::now()->startOfMonth()->subMonths($i);
            $end = $start->copy()->endOfMonth();

            if ($isManager) {
                $fin = $finance->summary($start, $end);

                return [
                    'label'        => $start->translatedFormat('M Y'),
                    'revenue'      => $fin['revenue'],
                    'gross_profit' => $fin['gross_profit'],
                    'net_profit'   => $fin['net_profit'],
                    'expenses'     => $fin['expenses_total'],
                    'purchases'    => $fin['purchases_total'],
                ];
            }

            return [
                'label'        => $start->translatedFormat('M Y'),
                'revenue'      => (int) $baseSales()->whereBetween('created_at', [$start, $end])->sum('total_amount'),
                'gross_profit' => 0,
                'net_profit'   => 0,
                'expenses'     => 0,
                'purchases'    => 0,
            ];
        })->values();

        // 5. Listes temps réel
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'completed')
            ->where('sales.created_at', '>=', $monthStart)
            ->when(! $isManager, fn ($q) => $q->where('sales.user_id', $user->id))
            ->groupBy('products.id', 'products.designation')
            ->selectRaw('products.id, products.designation, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as revenue')
            ->orderByDesc('qty')
            ->limit(6)
            ->get();

        $latestSales = $baseSales()
            ->with(['client:id,name', 'seller:id,name'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $lowStockAlerts = Product::where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'stock_alert')
            ->orderBy('stock_quantity')
            ->limit(8)
            ->get(['id', 'designation', 'stock_quantity', 'stock_alert', 'unit']);

        $outOfStockAlerts = Product::where('stock_quantity', '<=', 0)
            ->orderBy('designation')
            ->limit(8)
            ->get(['id', 'designation', 'stock_quantity', 'stock_alert', 'unit']);

        $overdueSalesCount = $isManager
            ? Sale::where('status', 'completed')->where('balance_due', '>', 0)->whereNotNull('due_date')->whereDate('due_date', '<', $today)->count()
            : 0;
        $overdueSalesAmount = $isManager
            ? (int) Sale::where('status', 'completed')->where('balance_due', '>', 0)->whereNotNull('due_date')->whereDate('due_date', '<', $today)->sum('balance_due')
            : 0;
        $overdueDebtsCount = $isManager
            ? \App\Models\CustomerDebt::whereIn('status', ['unpaid', 'partial'])->whereNotNull('due_date')->whereDate('due_date', '<', $today)->count()
            : 0;
        $overdueDebtsAmount = $isManager
            ? (int) \App\Models\CustomerDebt::whereIn('status', ['unpaid', 'partial'])->whereNotNull('due_date')->whereDate('due_date', '<', $today)->sum('balance_due')
            : 0;
        $overdueCount = $overdueSalesCount + $overdueDebtsCount;
        $overdueAmount = $overdueSalesAmount + $overdueDebtsAmount;

        return view('dashboard', compact(
            'isManager',
            'revenueToday',
            'revenueWeek',
            'revenueMonth',
            'revenueYear',
            'salesCountToday',
            'salesCountWeek',
            'salesCountMonth',
            'salesCountYear',
            'totalProducts',
            'inStockCount',
            'lowStockCount',
            'outOfStockCount',
            'stockValueCost',
            'stockValueSale',
            'totalClients',
            'monthFinance',
            'todayFinance',
            'receivables',
            'supplierPayables',
            'overdueCount',
            'overdueAmount',
            'dailySeries',
            'weeklySeries',
            'monthlySeries',
            'topProducts',
            'latestSales',
            'lowStockAlerts',
            'outOfStockAlerts'
        ));
    }
}
