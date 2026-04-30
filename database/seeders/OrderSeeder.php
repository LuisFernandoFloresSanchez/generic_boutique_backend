<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orders = [
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '123 Main St, City A',
                'payment_method' => 1,
                'total' => 1500.50,
                'status' => 'Completed',
                'tracking_number' => 1234567890,
                'tracking_name' => 'DHL',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '456 Elm St, City B',
                'payment_method' => 2,
                'total' => 200.00,
                'status' => 'Pending',
                'tracking_number' => 9876543210,
                'tracking_name' => 'UPS',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '789 Oak St, City C',
                'payment_method' => 3,
                'total' => 500.75,
                'status' => 'Shipped',
                'tracking_number' => 1231231230,
                'tracking_name' => 'FedEx',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '123 Main St, City A',
                'payment_method' => 2,
                'total' => 800.20,
                'status' => 'Completed',
                'tracking_number' => 4564564560,
                'tracking_name' => 'DHL',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '111 Pine St, City D',
                'payment_method' => 1,
                'total' => 300.00,
                'status' => 'Pending',
                'tracking_number' => 7897897890,
                'tracking_name' => 'UPS',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '222 Cedar St, City E',
                'payment_method' => 3,
                'total' => 1000.50,
                'status' => 'Cancelled',
                'tracking_number' => 3213213210,
                'tracking_name' => 'FedEx',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '333 Birch St, City F',
                'payment_method' => 1,
                'total' => 120.75,
                'status' => 'Completed',
                'tracking_number' => 6546546540,
                'tracking_name' => 'DHL',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '444 Willow St, City G',
                'payment_method' => 2,
                'total' => 220.99,
                'status' => 'Shipped',
                'tracking_number' => 9879879870,
                'tracking_name' => 'UPS',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '555 Maple St, City H',
                'payment_method' => 3,
                'total' => 75.25,
                'status' => 'Processing',
                'tracking_number' => 1236547890,
                'tracking_name' => 'FedEx',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 1,
                'order_date' => now(),
                'shipping_address' => '666 Spruce St, City I',
                'payment_method' => 1,
                'total' => 999.99,
                'status' => 'Completed',
                'tracking_number' => 3216549870,
                'tracking_name' => 'DHL',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($orders as $order) {
            Order::create($order);
        }
    }
}
