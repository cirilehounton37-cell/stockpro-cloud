<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Permissions can be defined later; for now we just create roles.
        $roles = ['admin', 'gerant', 'vendeur'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }
        // Example: you could add permissions and assign them to roles here.
    }
}
?>