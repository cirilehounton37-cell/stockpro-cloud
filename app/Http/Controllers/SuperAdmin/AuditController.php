<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with(['company:id,name', 'user:id,name,email']);

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->input('company_id'));
        }
        if ($action = trim((string) $request->input('action'))) {
            $query->where('action', 'like', "%{$action}%");
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->appends($request->except('page'));
        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('super-admin.audit.index', compact('logs', 'companies'));
    }
}
