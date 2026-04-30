<?php

namespace Database\Seeders;

use App\Models\SizeProduct;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SizeProductsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $sizeProducts = [
            ['product_id' => 1, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#e34726', 'price' => 200, 'stock' => 20],
            ['product_id' => 1, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#a9a9a9', 'price' => 200, 'stock' => 15],
            ['product_id' => 1, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#000000', 'price' => 200, 'stock' => 10],
            ['product_id' => 1, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#e34726', 'price' => 220, 'stock' => 20],
            ['product_id' => 1, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#a9a9a9', 'price' => 220, 'stock' => 15],
            ['product_id' => 1, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#000000', 'price' => 220, 'stock' => 10],
            ['product_id' => 1, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#e34726', 'price' => 240, 'stock' => 20],
            ['product_id' => 1, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#a9a9a9', 'price' => 240, 'stock' => 15],
            ['product_id' => 1, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#000000', 'price' => 240, 'stock' => 10],
            ['product_id' => 2, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#4f6d7a', 'price' => 300, 'stock' => 25],
            ['product_id' => 2, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#8b9dc3', 'price' => 300, 'stock' => 20],
            ['product_id' => 2, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#34495e', 'price' => 300, 'stock' => 15],
            ['product_id' => 2, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#4f6d7a', 'price' => 320, 'stock' => 25],
            ['product_id' => 2, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#8b9dc3', 'price' => 320, 'stock' => 20],
            ['product_id' => 2, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#34495e', 'price' => 320, 'stock' => 15],
            ['product_id' => 2, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#4f6d7a', 'price' => 340, 'stock' => 25],
            ['product_id' => 2, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#8b9dc3', 'price' => 340, 'stock' => 20],
            ['product_id' => 2, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#34495e', 'price' => 340, 'stock' => 15],
            ['product_id' => 3, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#9b7653', 'price' => 500, 'stock' => 30],
            ['product_id' => 3, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#d2b48c', 'price' => 500, 'stock' => 25],
            ['product_id' => 3, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#5c4033', 'price' => 500, 'stock' => 20],
            ['product_id' => 3, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#9b7653', 'price' => 520, 'stock' => 30],
            ['product_id' => 3, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#d2b48c', 'price' => 520, 'stock' => 25],
            ['product_id' => 3, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#5c4033', 'price' => 520, 'stock' => 20],
            ['product_id' => 3, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#9b7653', 'price' => 540, 'stock' => 30],
            ['product_id' => 3, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#d2b48c', 'price' => 540, 'stock' => 25],
            ['product_id' => 3, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#5c4033', 'price' => 540, 'stock' => 20],
            ['product_id' => 4, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c8a2c8', 'price' => 150, 'stock' => 10],
            ['product_id' => 4, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f3c6c6', 'price' => 150, 'stock' => 8],
            ['product_id' => 4, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d1e0e0', 'price' => 150, 'stock' => 5],
            ['product_id' => 4, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c8a2c8', 'price' => 170, 'stock' => 10],
            ['product_id' => 4, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f3c6c6', 'price' => 170, 'stock' => 8],
            ['product_id' => 4, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d1e0e0', 'price' => 170, 'stock' => 5],
            ['product_id' => 4, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c8a2c8', 'price' => 190, 'stock' => 10],
            ['product_id' => 4, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f3c6c6', 'price' => 190, 'stock' => 8],
            ['product_id' => 4, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d1e0e0', 'price' => 190, 'stock' => 5],
            ['product_id' => 5, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#6e6e6e', 'price' => 400, 'stock' => 12],
            ['product_id' => 5, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#4b4b4b', 'price' => 400, 'stock' => 10],
            ['product_id' => 5, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#2f4f4f', 'price' => 400, 'stock' => 8],
            ['product_id' => 5, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#6e6e6e', 'price' => 420, 'stock' => 12],
            ['product_id' => 5, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#4b4b4b', 'price' => 420, 'stock' => 10],
            ['product_id' => 5, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#2f4f4f', 'price' => 420, 'stock' => 8],
            ['product_id' => 5, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#6e6e6e', 'price' => 440, 'stock' => 12],
            ['product_id' => 5, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#4b4b4b', 'price' => 440, 'stock' => 10],
            ['product_id' => 5, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#2f4f4f', 'price' => 440, 'stock' => 8],
            ['product_id' => 6, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f5b041', 'price' => 250, 'stock' => 20],
            ['product_id' => 6, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f7dc6f', 'price' => 250, 'stock' => 15],
            ['product_id' => 6, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f39c12', 'price' => 250, 'stock' => 10],
            ['product_id' => 6, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f5b041', 'price' => 270, 'stock' => 20],
            ['product_id' => 6, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f7dc6f', 'price' => 270, 'stock' => 15],
            ['product_id' => 6, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f39c12', 'price' => 270, 'stock' => 10],
            ['product_id' => 6, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f5b041', 'price' => 290, 'stock' => 20],
            ['product_id' => 6, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f7dc6f', 'price' => 290, 'stock' => 15],
            ['product_id' => 6, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f39c12', 'price' => 290, 'stock' => 10],
            ['product_id' => 7, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#6c5b7b', 'price' => 180, 'stock' => 15],
            ['product_id' => 7, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c06c84', 'price' => 180, 'stock' => 12],
            ['product_id' => 7, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f8b400', 'price' => 180, 'stock' => 10],
            ['product_id' => 7, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#6c5b7b', 'price' => 200, 'stock' => 15],
            ['product_id' => 7, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c06c84', 'price' => 200, 'stock' => 12],
            ['product_id' => 7, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f8b400', 'price' => 200, 'stock' => 10],
            ['product_id' => 7, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#6c5b7b', 'price' => 220, 'stock' => 15],
            ['product_id' => 7, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c06c84', 'price' => 220, 'stock' => 12],
            ['product_id' => 7, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#f8b400', 'price' => 220, 'stock' => 10],
            ['product_id' => 8, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#b8a9c9', 'price' => 130, 'stock' => 12],
            ['product_id' => 8, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#a3c6c4', 'price' => 130, 'stock' => 10],
            ['product_id' => 8, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#7f8c8d', 'price' => 130, 'stock' => 8],
            ['product_id' => 8, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#b8a9c9', 'price' => 150, 'stock' => 12],
            ['product_id' => 8, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#a3c6c4', 'price' => 150, 'stock' => 10],
            ['product_id' => 8, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#7f8c8d', 'price' => 150, 'stock' => 8],
            ['product_id' => 8, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#b8a9c9', 'price' => 170, 'stock' => 12],
            ['product_id' => 8, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#a3c6c4', 'price' => 170, 'stock' => 10],
            ['product_id' => 8, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#7f8c8d', 'price' => 170, 'stock' => 8],
            ['product_id' => 9, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d9a8a0', 'price' => 120, 'stock' => 25],
            ['product_id' => 9, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d8a0a0', 'price' => 120, 'stock' => 20],
            ['product_id' => 9, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c46262', 'price' => 120, 'stock' => 15],
            ['product_id' => 9, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d9a8a0', 'price' => 140, 'stock' => 25],
            ['product_id' => 9, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d8a0a0', 'price' => 140, 'stock' => 20],
            ['product_id' => 9, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c46262', 'price' => 140, 'stock' => 15],
            ['product_id' => 9, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d9a8a0', 'price' => 160, 'stock' => 25],
            ['product_id' => 9, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#d8a0a0', 'price' => 160, 'stock' => 20],
            ['product_id' => 9, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Gris', 'color' => '#c46262', 'price' => 160, 'stock' => 15],
            ['product_id' => 10, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#3e3b3a', 'price' => 500, 'stock' => 10],
            ['product_id' => 10, 'size_id' => 1, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#1c1c1c', 'price' => 500, 'stock' => 8],
            ['product_id' => 10, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#3e3b3a', 'price' => 520, 'stock' => 10],
            ['product_id' => 10, 'size_id' => 2, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#1c1c1c', 'price' => 520, 'stock' => 8],
            ['product_id' => 10, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#3e3b3a', 'price' => 540, 'stock' => 10],
            ['product_id' => 10, 'size_id' => 3, 'description' => 'description for product', 'colorName' => 'Rojo', 'color' => '#1c1c1c', 'price' => 540, 'stock' => 8],
        ];

        foreach ($sizeProducts as $sizeProduct) {
            SizeProduct::create($sizeProduct);
        }
    }
}
