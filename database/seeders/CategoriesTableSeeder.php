<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Ropa de Mujer'],
            ['name' => 'Ropa de Hombre'],
            ['name' => 'Chaquetas y Abrigos'],
            ['name' => 'Calzado'],
            ['name' => 'Accesorios'],
            ['name' => 'Prendas Deportivas'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
