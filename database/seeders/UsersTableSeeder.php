<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UsersTableSeeder extends Seeder
{
    public function run()
    {
        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $gerantRole = Role::firstOrCreate(['name' => 'gerant']);
        $vendeurRole = Role::firstOrCreate(['name' => 'vendeur']);

        // Admin – credentials from .env
        $admin = User::create([
            'name' => 'Administrateur',
            'email' => env('ADMIN_EMAIL'),
            'password' => Hash::make(env('ADMIN_PASSWORD')),
        ]);
        $admin->assignRole($adminRole);

        // Gerants
        for ($i = 1; $i <= 2; $i++) {
            $gerant = User::create([
                'name' => "Gérant $i",
                'email' => "gerant{$i}@stockpro.cloud",
                'password' => Hash::make('password'),
            ]);
            $gerant->assignRole($gerantRole);
        }

        // Vendeurs
        for ($i = 1; $i <= 3; $i++) {
            $vendeur = User::create([
                'name' => "Vendeur $i",
                'email' => "vendeur{$i}@stockpro.cloud",
                'password' => Hash::make('password'),
            ]);
            $vendeur->assignRole($vendeurRole);
        }
    }
}
?>