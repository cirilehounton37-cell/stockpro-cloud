<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientsTableSeeder extends Seeder
{
    public function run()
    {
        $clients = [
            ['name' => 'Client A', 'phone' => '+229 90 00 00 01', 'address' => 'Cotonou'],
            ['name' => 'Client B', 'phone' => '+229 90 00 00 02', 'address' => 'Porto‑Novo'],
            ['name' => 'Client C', 'phone' => '+229 90 00 00 03', 'address' => 'Parakou'],
            ['name' => 'Client D', 'phone' => '+229 90 00 00 04', 'address' => 'Abomey'],
            ['name' => 'Client E', 'phone' => '+229 90 00 00 05', 'address' => 'Djougou'],
        ];

        foreach ($clients as $c) {
            Client::create($c);
        }
    }
}
?>