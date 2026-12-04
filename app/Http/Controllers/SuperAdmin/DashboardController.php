<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalCompanies = Company::count();
        $activeCompanies = Company::where('status', Company::STATUS_ACTIVE)->count();
        $suspendedCompanies = Company::where('status', Company::STATUS_SUSPENDED)->count();
        $totalUsers = User::where('is_super_admin', false)->count();

        // Statistiques agrégées anonymes (aucune donnée commerciale privée d'entreprise exposée)
        [$totalProducts, $totalCompletedSales] = TenantContext::withoutScoping(function () {
            return [
                Product::count(),
                Sale::where('status', 'completed')->count(),
            ];
        });

        $recentCompanies = Company::withCount('users')
            ->latest()
            ->limit(6)
            ->get();

        $recentLogs = AuditLog::with(['company:id,name', 'user:id,name,email'])
            ->latest('created_at')
            ->limit(10)
            ->get();

        $planStats = Company::selectRaw('plan_code, COUNT(*) as total')
            ->groupBy('plan_code')
            ->pluck('total', 'plan_code');

        return view('super-admin.dashboard', compact(
            'totalCompanies',
            'activeCompanies',
            'suspendedCompanies',
            'totalUsers',
            'totalProducts',
            'totalCompletedSales',
            'recentCompanies',
            'recentLogs',
            'planStats'
        ));
    }
}
