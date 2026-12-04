<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    /**
     * Journal d'activité strictement limité à l'entreprise active.
     */
    public function index(Request $request): View
    {
        $companyId = TenantContext::id();

        $query = AuditLog::with(['user:id,name,email'])
            ->where('company_id', $companyId);

        if ($action = trim((string) $request->input('action'))) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $logs = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->appends($request->except('page'));

        $users = User::where('company_id', $companyId)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('audit.index', compact('logs', 'users'));
    }
}
