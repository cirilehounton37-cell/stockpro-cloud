<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::where('company_id', TenantContext::id())
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::where('company_id', TenantContext::id())->orderBy('name')->get();
        return view('users.create', compact('roles'));
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $role = $data['role'];
        unset($data['role']);

        $data['company_id'] = TenantContext::id();
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);
        $user->syncRoles($role);

        AuditService::log('user.created', "Création de l'utilisateur {$user->email} (rôle : {$role})", $user);

        return redirect()->route('admin.users.index')->with('success', 'Utilisateur créé avec succès');
    }

    public function edit(User $user)
    {
        $this->ensureSameCompany($user);
        $roles = Role::where('company_id', TenantContext::id())->orderBy('name')->get();
        return view('users.edit', compact('user', 'roles'));
    }

    public function update(UserRequest $request, User $user)
    {
        $this->ensureSameCompany($user);
        $data = $request->validated();
        $role = $data['role'];
        unset($data['role']);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        $user->syncRoles($role);

        AuditService::log('user.updated', "Mise à jour de l'utilisateur {$user->email} (rôle : {$role})", $user);

        return redirect()->route('admin.users.index')->with('success', 'Utilisateur mis à jour');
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