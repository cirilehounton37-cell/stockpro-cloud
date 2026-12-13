<?php

namespace App\Http\Controllers;

use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    /** Rôles dont l'administrateur peut régler les droits. */
    private const EDITABLE_ROLES = ['gerant', 'vendeur', 'comptable'];

    /**
     * Une action qui en demande une autre : le droit de consultation
     * est ajouté automatiquement.
     */
    private const REQUIRES = [
        'products.manage'   => 'products.view',
        'categories.manage' => 'categories.view',
        'sales.create'      => 'sales.view',
        'sales.cancel'      => 'sales.view',
        'clients.create'    => 'clients.view',
        'clients.manage'    => 'clients.view',
        'clients.collect'   => 'clients.view',
        'stock.adjust'      => 'stock.view',
        'expenses.manage'   => 'expenses.view',
        'reports.export'    => 'reports.view',
    ];

    public function index(): View
    {
        $companyId = TenantContext::id();
        $roles = Role::where('company_id', $companyId)
            ->where('name', '!=', 'admin')
            ->with('permissions')
            ->orderBy('id')
            ->get()
            ->keyBy('name');

        $groups = PermissionCatalog::groups();

        return view('roles.index', compact('roles', 'groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
        ]);

        $slug = \Illuminate\Support\Str::slug(trim($data['name']), '_');
        if ($slug === '' || $slug === 'admin' || $slug === 'super_admin') {
            return back()->with('error', 'Nom de rôle réservé ou invalide.');
        }

        if (Role::where('company_id', $companyId)->where('name', $slug)->exists()) {
            return back()->with('error', "Le rôle « {$slug} » existe déjà.");
        }

        Role::create([
            'name'       => $slug,
            'guard_name' => 'web',
            'company_id' => $companyId,
        ]);

        return redirect()->route('admin.roles.index')->with('success', "Rôle personnalisé « {$slug} » créé.");
    }

    public function update(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $catalog = array_keys(PermissionCatalog::all());

        $data = $request->validate([
            'permissions'     => ['nullable', 'array'],
            'permissions.*'   => ['array'],
            'permissions.*.*' => ['string', Rule::in($catalog)],
        ]);

        $editableRoles = Role::where('company_id', $companyId)
            ->where('name', '!=', 'admin')
            ->get();

        foreach ($editableRoles as $role) {
            $selected = $data['permissions'][$role->name] ?? [];

            // Ajouter automatiquement le droit de consultation nécessaire
            foreach ($selected as $permission) {
                if (isset(self::REQUIRES[$permission])) {
                    $selected[] = self::REQUIRES[$permission];
                }
            }

            $role->syncPermissions(array_values(array_unique($selected)));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')->with('success', "Droits d'accès enregistrés");
    }
}