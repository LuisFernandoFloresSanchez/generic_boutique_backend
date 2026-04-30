<?php

namespace Database\Seeders;
use App\Models\Order;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrdersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orders = [
            [
                'user_id'          => 1,
                'order_date'       => now(),
                'shipping_address' => '123 las viñas, Cuu City',
                'payment_method'   => 1,
                'total'            => 99.99,
                'status'           => 'Pending',
                'tracking_number'  => '',
                'tracking_name'    => '',
                'estimated_delivery' => null,
                'delivery_address_id' => 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'user_id'          => 1,
                'order_date'       => now(),
                'shipping_address' => '1132 Industrias, Cuu City',
                'payment_method'   => 1,
                'total'            => 50.97,
                'status'           => 'Pending',
                'tracking_number'  => '',
                'tracking_name'    => '',
                'estimated_delivery' => null,
                'delivery_address_id' => 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]
        ];
        foreach ($orders as $order) {
            Order::create($order);
        }
    }
}
