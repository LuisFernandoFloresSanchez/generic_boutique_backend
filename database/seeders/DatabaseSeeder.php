<?php

namespace Database\Seeders;

use Google\Service\Dfareporting\Resource\Sizes;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $this->call(ProductsTableSeeder::class);
        $this->call(CategoriesTableSeeder::class);
        $this->call(CategoryProductSeeder::class);
        $this->call(PromotionSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(SizesTableSeeder::class);
        $this->call(SizeProductsSeeder::class);
        $this->call(OrderSeeder::class);
        $this->call(OrderProductSeeder::class);

    }
}
