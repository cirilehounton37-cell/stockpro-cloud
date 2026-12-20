<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::where('company_id', TenantContext::id())
            ->with('roles')
            ->withCount(['sales as sales_count' => fn ($q) => $q->where('status', 'completed')])
            ->withSum(['sales as sales_revenue' => fn ($q) => $q->where('status', 'completed')], 'total_amount')
            ->orderBy('name')
            ->paginate(15);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::where('company_id', TenantContext::id())->orderBy('name')->get();
        $permissionGroups = PermissionCatalog::groups();

        return view('users.create', compact('roles', 'permissionGroups'));
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $role = $data['role'];
        $directPermissions = $data['direct_permissions'] ?? [];
        $skipVerification = $request->boolean('skip_email_verification');
        unset($data['role'], $data['direct_permissions'], $data['skip_email_verification']);

        $requireVerification = (bool) config('app.require_email_verification', false);

        $data['company_id'] = TenantContext::id();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['password'] = Hash::make($data['password']);
        if (! $requireVerification || $skipVerification) {
            $data['email_verified_at'] = now();
        }

        $user = User::create($data);
        $user->syncRoles($role);
        $user->syncPermissions($directPermissions);

        $message = 'Employé / utilisateur créé avec succès';
        if ($requireVerification && ! $skipVerification) {
            try {
                event(new Registered($user));
                $message .= ' — un e-mail de vérification lui a été envoyé.';
            } catch (\Throwable $e) {
                Log::warning("[STOCKPRO] Échec d'envoi d'e-mail de vérification pour {$user->email} : " . $e->getMessage());
                $user->forceFill(['email_verified_at' => now()])->save();
                $message .= ' (compte activé automatiquement suite à une erreur SMTP).';
            }
        }

        AuditService::log('user.created', "Création de l'utilisateur {$user->email} (rôle : {$role})", $user);

        return redirect()->route('admin.users.index')->with('success', $message);
    }

    public function edit(User $user)
    {
        $this->ensureSameCompany($user);
        $roles = Role::where('company_id', TenantContext::id())->orderBy('name')->get();
        $permissionGroups = PermissionCatalog::groups();
        $userDirectPermissions = $user->getDirectPermissions()->pluck('name')->all();

        return view('users.edit', compact('user', 'roles', 'permissionGroups', 'userDirectPermissions'));
    }

    public function update(UserRequest $request, User $user)
    {
        $this->ensureSameCompany($user);
        $data = $request->validated();
        $role = $data['role'];
        $directPermissions = $data['direct_permissions'] ?? [];
        unset($data['role'], $data['direct_permissions']);

        if ($user->id !== Auth::id()) {
            $data['is_active'] = $request->boolean('is_active', true);
        } else {
            unset($data['is_active']);
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        $user->syncRoles($role);
        $user->syncPermissions($directPermissions);

        AuditService::log('user.updated', "Mise à jour de l'utilisateur {$user->email} (rôle : {$role})", $user);

        return redirect()->route('admin.users.index')->with('success', 'Employé / utilisateur mis à jour');
    }

    public function destroy(User $user)
    {
        $this->ensureSameCompany($user);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $email = $user->email;
        $user->delete();
        AuditService::log('user.deleted', "Suppression de l'utilisateur {$email}");

        return back()->with('success', 'Utilisateur supprimé');
    }

    private function ensureSameCompany(User $user): void
    {
        if ((int) $user->company_id !== TenantContext::id()) {
            abort(403, "Accès interdit : cet utilisateur n'appartient pas à votre entreprise.");
        }
    }
}
