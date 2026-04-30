<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * como ejecutar el seeder [php artisan db:seed --class=ProductsTableSeeder]
     */
    public function run(): void
    {
        $products = [
            ['name' => 'Blusa', 'brand' => 'Zara', 'status' => 1, 'created_by' => 'Juan Pérez', 'updated_by' => 'Ana Gómez'],
            ['name' => 'Pantalón', 'brand' => 'Levi\'s', 'status' => 1, 'created_by' => 'Laura Martínez', 'updated_by' => 'Carlos López'],
            ['name' => 'Zapatos', 'brand' => 'Nike', 'status' => 1, 'created_by' => 'Luis García', 'updated_by' => 'Sofía Ramírez'],
            ['name' => 'Sombrero', 'brand' => 'Gucci', 'status' => 1, 'created_by' => 'Ana Gómez', 'updated_by' => 'Juan Pérez'],
            ['name' => 'Chaqueta', 'brand' => 'North Face', 'status' => 1, 'created_by' => 'Carlos López', 'updated_by' => 'Laura Martínez'],
            ['name' => 'Camisa', 'brand' => 'H&M', 'status' => 1, 'created_by' => 'Sofía Ramírez', 'updated_by' => 'Luis García'],
            ['name' => 'Falda', 'brand' => 'Forever 21', 'status' => 1, 'created_by' => 'Juan Pérez', 'updated_by' => 'Ana Gómez'],
            ['name' => 'Bufanda', 'brand' => 'Burberry', 'status' => 1, 'created_by' => 'Laura Martínez', 'updated_by' => 'Carlos López'],
            ['name' => 'Guantes', 'brand' => 'Calvin Klein', 'status' => 1, 'created_by' => 'Luis García', 'updated_by' => 'Sofía Ramírez'],
            ['name' => 'Chaqueta de cuero', 'brand' => 'Tommy Hilfiger', 'status' => 1, 'created_by' => 'Ana Gómez', 'updated_by' => 'Juan Pérez'],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
