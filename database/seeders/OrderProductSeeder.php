<?php

namespace Database\Seeders;

use App\Models\OrderProduct;
use Illuminate\Database\Seeder;

class OrderProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orderProducts = [
            [
                'order_id' => 1,
                'size_product_id' => 1,
                'quantity' => 2,
                'subtotal' => 400.00,
                'status' => 1,
            ],
            [
                'order_id' => 1,
                'size_product_id' => 2,
                'quantity' => 1,
                'subtotal' => 200.00,
                'status' => 1,
            ],
            [
                'order_id' => 2,
                'size_product_id' => 19,
                'quantity' => 3,
                'subtotal' => 600.00,
                'status' => 1,
            ],
            [
                'order_id' => 2,
                'size_product_id' => 20,
                'quantity' => 1,
                'subtotal' => 220.00,
                'status' => 1,
            ],
            [
                'order_id' => 3,
                'size_product_id' => 28,
                'quantity' => 2,
                'subtotal' => 440.00,
                'status' => 1,
            ],
            [
                'order_id' => 3,
                'size_product_id' => 29,
                'quantity' => 2,
                'subtotal' => 440.00,
                'status' => 1,
            ],
            [
                'order_id' => 4,
                'size_product_id' => 7,
                'quantity' => 1,
                'subtotal' => 240.00,
                'status' => 1,
            ],
            [
                'order_id' => 4,
                'size_product_id' => 37,
                'quantity' => 1,
                'subtotal' => 240.00,
                'status' => 1,
            ],
            [
                'order_id' => 5,
                'size_product_id' => 38,
                'quantity' => 3,
                'subtotal' => 720.00,
                'status' => 1,
            ],
            [
                'order_id' => 5,
                'size_product_id' => 10,
                'quantity' => 1,
                'subtotal' => 300.00,
                'status' => 1,
            ],
            [
                'order_id' => 6,
                'size_product_id' => 1, 
                'quantity' => 1,
                'subtotal' => 1000.50,
                'status' => 1,
            ],
            [
                'order_id' => 7,
                'size_product_id' => 47, 
                'quantity' => 1,
                'subtotal' => 120.75,
                'status' => 1,
            ],
            [
                'order_id' => 8,
                'size_product_id' => 65, 
                'quantity' => 1,
                'subtotal' => 220.99,
                'status' => 1,
            ],
            [
                'order_id' => 9,
                'size_product_id' => 75, 
                'quantity' => 1,
                'subtotal' => 75.25,
                'status' => 1,
            ],
            [
                'order_id' => 10,
                'size_product_id' => 87, 
                'quantity' => 1,
                'subtotal' => 999.99,
                'status' => 1,
            ]
        ];

        foreach ($orderProducts as $orderProduct) {
            OrderProduct::create($orderProduct);
        }
    }
}
