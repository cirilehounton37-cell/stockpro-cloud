<?php

namespace Database\Seeders;

use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Créer toutes les permissions
        foreach (array_keys(PermissionCatalog::all()) as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // 2. Créer les rôles s'ils n'existent pas
        $roles = [];
        foreach (['admin', 'gerant', 'vendeur'] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 3. L'administrateur reçoit toutes les permissions
        $roles['admin']->syncPermissions(Permission::all());

        // 4. Valeurs par défaut des autres rôles, seulement si le rôle n'a encore rien
        //    (pour ne jamais écraser les réglages faits plus tard par l'administrateur)
        foreach (PermissionCatalog::defaults() as $roleName => $permissions) {
            $role = $roles[$roleName];

            if ($role->permissions()->count() === 0) {
                $role->syncPermissions($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}