<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('company:id,name,status');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->input('company_id'));
        }

        $users = $query->orderByDesc('created_at')->paginate(20)->appends($request->except('page'));
        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('super-admin.users.index', compact('users', 'companies'));
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte Super Administrateur.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'activé' : 'désactivé';

        AuditService::log(
            'super_admin.user_status_changed',
            "Compte {$user->email} {$state} par le Super Administrateur",
            $user,
            ['is_active' => $user->is_active],
            $user->company_id
        );

        return back()->with('success', "Compte {$user->email} {$state}.");
    }
}
