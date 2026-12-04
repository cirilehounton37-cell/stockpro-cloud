<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductsTableSeeder extends Seeder
{
    public function run()
    {
        // Assumes categories already seeded
        $categories = Category::pluck('id')->toArray();
        $units = ['pcs', 'kg', 'litre'];
        for ($i = 1; $i <= 20; $i++) {
            $categoryId = $categories[array_rand($categories)];
            $designation = "Produit $i";
            Product::create([
                'designation' => $designation,
                'reference' => 'REF' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'barcode' => 'BAR' . str_pad($i, 8, '0', STR_PAD_LEFT),
                'category_id' => $categoryId,
                'photo_path' => null,
                'purchase_price' => rand(500, 5000), // FCFA
                'sale_price' => rand(6000, 15000),
                'stock_quantity' => rand(10, 200),
                'stock_alert' => rand(5, 20),
                'unit' => $units[array_rand($units)],
            ]);
        }
    }
}
?>