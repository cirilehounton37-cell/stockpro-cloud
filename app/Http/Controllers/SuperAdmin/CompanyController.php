<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $query = Company::withCount('users');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $companies = $query->orderByDesc('created_at')->paginate(15)->appends($request->except('page'));

        return view('super-admin.companies.index', compact('companies'));
    }

    public function show(Company $company): View
    {
        // Consultation des informations générales uniquement (jamais les données commerciales privées)
        $company->loadCount('users');
        $users = $company->users()->orderBy('name')->get(['id', 'name', 'email', 'is_active', 'last_login_at', 'created_at']);
        $logs = AuditLog::where('company_id', $company->id)
            ->with('user:id,name,email')
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('super-admin.companies.show', compact('company', 'users', 'logs'));
    }

    public function toggleStatus(Company $company): RedirectResponse
    {
        $newStatus = $company->status === Company::STATUS_ACTIVE
            ? Company::STATUS_SUSPENDED
            : Company::STATUS_ACTIVE;

        $oldStatus = $company->status;
        $company->update(['status' => $newStatus]);

        AuditService::log(
            'super_admin.company_status_changed',
            "Statut de {$company->name} modifié : {$oldStatus} → {$newStatus}",
            $company,
            ['old_status' => $oldStatus, 'new_status' => $newStatus],
            $company->id
        );

        return back()->with('success', "Statut de l'entreprise mis à jour ({$newStatus}).");
    }

    public function updatePlan(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'plan_code'            => ['required', Rule::in(['free', 'starter', 'pro', 'enterprise'])],
            'subscription_ends_at' => ['nullable', 'date'],
        ]);

        $company->update($data);

        AuditService::log(
            'super_admin.company_plan_updated',
            "Plan de {$company->name} mis à jour vers {$data['plan_code']}",
            $company,
            $data,
            $company->id
        );

        return back()->with('success', "Offre de l'entreprise mise à jour.");
    }

    public function requestSupportAccess(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        AuditService::log(
            'super_admin.support_access_requested',
            "Demande d'accès support exceptionnel journalisée pour {$company->name}",
            $company,
            ['reason' => $data['reason']],
            $company->id
        );

        return back()->with('success', "Demande d'intervention support enregistrée et journalisée.");
    }
}
