<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShippingCostsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shippingCosts = [
            ['state' => 'Aguascalientes', 'cost' => 150.00, 'estimated_days' => 3],
            ['state' => 'Baja California', 'cost' => 200.00, 'estimated_days' => 5],
            ['state' => 'Baja California Sur', 'cost' => 220.00, 'estimated_days' => 6],
            ['state' => 'Campeche', 'cost' => 180.00, 'estimated_days' => 4],
            ['state' => 'Chiapas', 'cost' => 190.00, 'estimated_days' => 5],
            ['state' => 'Chihuahua', 'cost' => 210.00, 'estimated_days' => 5],
            ['state' => 'Ciudad de México', 'cost' => 100.00, 'estimated_days' => 2],
            ['state' => 'Coahuila', 'cost' => 170.00, 'estimated_days' => 4],
            ['state' => 'Colima', 'cost' => 160.00, 'estimated_days' => 3],
            ['state' => 'Durango', 'cost' => 180.00, 'estimated_days' => 4],
            ['state' => 'Estado de México', 'cost' => 120.00, 'estimated_days' => 2],
            ['state' => 'Guanajuato', 'cost' => 140.00, 'estimated_days' => 3],
            ['state' => 'Guerrero', 'cost' => 170.00, 'estimated_days' => 4],
            ['state' => 'Hidalgo', 'cost' => 130.00, 'estimated_days' => 3],
            ['state' => 'Jalisco', 'cost' => 150.00, 'estimated_days' => 3],
            ['state' => 'Michoacán', 'cost' => 160.00, 'estimated_days' => 4],
            ['state' => 'Morelos', 'cost' => 130.00, 'estimated_days' => 3],
            ['state' => 'Nayarit', 'cost' => 170.00, 'estimated_days' => 4],
            ['state' => 'Nuevo León', 'cost' => 160.00, 'estimated_days' => 3],
            ['state' => 'Oaxaca', 'cost' => 180.00, 'estimated_days' => 4],
            ['state' => 'Puebla', 'cost' => 140.00, 'estimated_days' => 3],
            ['state' => 'Querétaro', 'cost' => 140.00, 'estimated_days' => 3],
            ['state' => 'Quintana Roo', 'cost' => 200.00, 'estimated_days' => 5],
            ['state' => 'San Luis Potosí', 'cost' => 150.00, 'estimated_days' => 3],
            ['state' => 'Sinaloa', 'cost' => 190.00, 'estimated_days' => 4],
            ['state' => 'Sonora', 'cost' => 210.00, 'estimated_days' => 5],
            ['state' => 'Tabasco', 'cost' => 180.00, 'estimated_days' => 4],
            ['state' => 'Tamaulipas', 'cost' => 170.00, 'estimated_days' => 4],
            ['state' => 'Tlaxcala', 'cost' => 130.00, 'estimated_days' => 3],
            ['state' => 'Veracruz', 'cost' => 160.00, 'estimated_days' => 4],
            ['state' => 'Yucatán', 'cost' => 190.00, 'estimated_days' => 5],
            ['state' => 'Zacatecas', 'cost' => 160.00, 'estimated_days' => 4],
        ];

        foreach ($shippingCosts as $shippingCost) {
            DB::table('shipping_costs')->insert([
                'state' => $shippingCost['state'],
                'cost' => $shippingCost['cost'],
                'estimated_days' => $shippingCost['estimated_days'],
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
