<?php

namespace Database\Seeders;

use App\Models\OrderProduct;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderProductsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orderProduct = [
            [
                'order_id' => 11,
                'size_product_id' => 1,
                'quantity' => 2,
                'subtotal' => 99.99,
                'status' => 1,
            ],
            [
                'order_id' => 12,
                'size_product_id' => 2,
                'quantity' => 1,
                'subtotal' => 50.97,
                'status' => 1,
            ],
        ];
        foreach ($orderProduct as $product) {
            OrderProduct::create($product);
        }
    }
}
