<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Roti Cokelat',
                'price' => 6000,
                'stock' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'Keripik Singkong',
                'price' => 5000,
                'stock' => 25,
                'is_active' => true,
            ],
            [
                'name' => 'Mi Cup',
                'price' => 7000,
                'stock' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Air Mineral 600ml',
                'price' => 3000,
                'stock' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Kopi Kemasan 200ml',
                'price' => 7500,
                'stock' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Teh Botol',
                'price' => 5000,
                'stock' => 30,
                'is_active' => true,
            ],
            [
                'name' => 'Pulpen Gel 0.5mm',
                'price' => 3500,
                'stock' => 50,
                'is_active' => true,
            ],
            [
                'name' => 'Buku Tulis 38 Lembar',
                'price' => 5000,
                'stock' => 40,
                'is_active' => true,
            ],
            [
                'name' => 'Map Kancing Folio',
                'price' => 2500,
                'stock' => 35,
                'is_active' => true,
            ],
            [
                'name' => 'Stabilo',
                'price' => 6000,
                'stock' => 25,
                'is_active' => true,
            ],
            [
                'name' => 'Flashdisk 32GB',
                'price' => 55000,
                'stock' => 10,
                'is_active' => true,
            ],
            [
                'name' => 'Lem Tembak Kecil',
                'price' => 12000,
                'stock' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Karton Manila',
                'price' => 3000,
                'stock' => 40,
                'is_active' => true,
            ],
            [
                'name' => 'Cat Air 12 Warna',
                'price' => 15000,
                'stock' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Es Teh Botol',
                'price' => 5000,
                'stock' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Donat Kampus',
                'price' => 4000,
                'stock' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                $product
            );
        }
    }
}
