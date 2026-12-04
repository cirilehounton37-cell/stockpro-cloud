<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsTableSeeder extends Seeder
{
    public function run()
    {
        Setting::create([
            'key' => 'company_name',
            'value' => json_encode(['value' => 'StockPro Cloud']),
        ]);
        Setting::create([
            'key' => 'company_address',
            'value' => json_encode(['value' => 'Cotonou, Bénin']),
        ]);
        Setting::create([
            'key' => 'company_phone',
            'value' => json_encode(['value' => '+229 00 00 00 00']),
        ]);
        Setting::create([
            'key' => 'company_logo',
            'value' => json_encode(['path' => null]),
        ]);
        Setting::create([
            'key' => 'currency',
            'value' => json_encode(['code' => 'XOF']),
        ]);
        Setting::create([
            'key' => 'tva',
            'value' => json_encode(['percentage' => 0]),
        ]);
        Setting::create([
            'key' => 'invoice_format',
            'value' => json_encode(['prefix' => 'INV-', 'pad' => 4]),
        ]);
    }
}
?>