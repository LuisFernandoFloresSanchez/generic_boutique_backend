<?php

namespace Database\Seeders;

use App\Models\CategoryProduct;
use Illuminate\Database\Seeder;

class CategoryProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryProducts = [
            // Categoria: Ropa de Mujer
            ['product_id' => 1, 'category_id' => 1], // Blusa
            ['product_id' => 2, 'category_id' => 1], // Pantalón
            ['product_id' => 6, 'category_id' => 1], // Camisa
            ['product_id' => 7, 'category_id' => 1], // Falda
            ['product_id' => 8, 'category_id' => 1], // Bufanda

            // Categoria: Ropa de Hombre
            ['product_id' => 3, 'category_id' => 2], // Zapatos
            ['product_id' => 4, 'category_id' => 2], // Sombrero
            ['product_id' => 5, 'category_id' => 2], // Chaqueta
            ['product_id' => 9, 'category_id' => 2], // Guantes
            ['product_id' => 10, 'category_id' => 2], // Chaqueta de cuero

            // Categoria: Chaquetas y Abrigos
            ['product_id' => 5, 'category_id' => 3], // Chaqueta

            // Categoria: Calzado
            ['product_id' => 3, 'category_id' => 4], // Zapatos
        
            // Categoria: Accesorios
            ['product_id' => 8, 'category_id' => 5], // Bufanda

            // Categoria: Prendas Deportivas
            ['product_id' => 1, 'category_id' => 6], // Blusa
        ];

        foreach ($categoryProducts as $categoryProduct) {
            CategoryProduct::create($categoryProduct);
        }
    }
}
