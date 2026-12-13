<?php

namespace App\Services;

use App\Models\CustomerDebt;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockLoss;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Calculs financiers exacts en entiers FCFA (XOF) pour l'entreprise courante.
 */
class FinanceService
{
    public function summary(?Carbon $from = null, ?Carbon $to = null, ?int $sellerId = null): array
    {
        $companyId = TenantContext::id();

        $salesQuery = Sale::where('status', 'completed')
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when($sellerId, fn ($q) => $q->where('user_id', $sellerId));

        $revenue = (int) (clone $salesQuery)->sum('total_amount');
        $salesCount = (clone $salesQuery)->count();

        $cogs = (int) DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'completed')
            ->when($from, fn ($q) => $q->where('sales.created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('sales.created_at', '<=', $to->copy()->endOfDay()))
            ->when($sellerId, fn ($q) => $q->where('sales.user_id', $sellerId))
            ->selectRaw('COALESCE(SUM(sale_items.purchase_price * sale_items.quantity), 0) as c')
            ->value('c');

        $returnedRevenue = (int) DB::table('sale_returns')
            ->join('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->where('sale_returns.company_id', $companyId)
            ->where('sales.status', 'completed')
            ->when($from, fn ($q) => $q->where('sale_returns.created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('sale_returns.created_at', '<=', $to->copy()->endOfDay()))
            ->when($sellerId, fn ($q) => $q->where('sales.user_id', $sellerId))
            ->sum('sale_returns.total_returned');

        $returnedCogs = (int) DB::table('sale_return_items')
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->join('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->where('sale_returns.company_id', $companyId)
            ->where('sales.status', 'completed')
            ->when($from, fn ($q) => $q->where('sale_returns.created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('sale_returns.created_at', '<=', $to->copy()->endOfDay()))
            ->when($sellerId, fn ($q) => $q->where('sales.user_id', $sellerId))
            ->selectRaw('COALESCE(SUM(sale_return_items.purchase_price * sale_return_items.quantity), 0) as c')
            ->value('c');

        $revenue = max(0, $revenue - $returnedRevenue);
        $cogs = max(0, $cogs - $returnedCogs);
        $grossProfit = $revenue - $cogs;

        $expensesTotal = (int) Expense::query()
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to->toDateString()))
            ->sum('amount');

        $purchasesTotal = (int) Purchase::where('status', 'received')
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->copy()->endOfDay()))
            ->sum('total_amount');

        $lossesTotal = (int) StockLoss::query()
            ->when($from, fn ($q) => $q->whereDate('loss_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('loss_date', '<=', $to->toDateString()))
            ->sum('loss_value');

        $netProfit = $grossProfit - $expensesTotal - $lossesTotal;

        return [
            'revenue'         => $revenue,
            'sales_count'     => $salesCount,
            'cogs'            => $cogs,
            'gross_profit'    => $grossProfit,
            'expenses_total'  => $expensesTotal,
            'losses_total'    => $lossesTotal,
            'net_profit'      => $netProfit,
            'purchases_total' => $purchasesTotal,
        ];
    }

    public function totalClientReceivables(): int
    {
        $salesDue = (int) Sale::where('status', 'completed')->sum('balance_due');
        $manualDue = (int) CustomerDebt::whereIn('status', ['unpaid', 'partial'])->sum('balance_due');

        return $salesDue + $manualDue;
    }

    public function totalSupplierPayables(): int
    {
        return (int) Purchase::where('status', 'received')->sum('balance_due');
    }
}
