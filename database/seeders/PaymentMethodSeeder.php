<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('payment_methods')->insert([
            [
                'type' => 'OXXO',
                'details' => 'Pago en tiendas OXXO',
                'status' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'type' => 'PayPal',
                'details' => 'Pago a través de PayPal',
                'status' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'type' => 'Mercado Pago',
                'details' => 'Pago mediante Mercado Pago',
                'status' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }
}
