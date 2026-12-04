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
            ->whereIn('name', self::EDITABLE_ROLES)
            ->with('permissions')
            ->get()
            ->keyBy('name');

        $groups = PermissionCatalog::groups();

        return view('roles.index', compact('roles', 'groups'));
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

        foreach (self::EDITABLE_ROLES as $roleName) {
            $role = Role::where('company_id', $companyId)
                ->where('name', $roleName)
                ->first();

            if (! $role) {
                continue;
            }

            $selected = $data['permissions'][$roleName] ?? [];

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