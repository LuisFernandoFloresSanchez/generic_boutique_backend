<?php

namespace Database\Seeders;

use App\Models\Promotion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Inserta promociones en la base de datos
        Promotion::create([
            'name' => 'Descuento de Verano',
            'description' => 'Descuento del 20% en todos los productos de verano.',
            'discount' => 20,
            'type' => '%',
            'start_date' => '2024-06-01',
            'end_date' => '2024-06-30',
            'status' => true,
            'created_by' => 'admin'
        ]);

        Promotion::create([
            'name' => 'Descuento de Invierno',
            'description' => 'Descuento de $50 en abrigos y chaquetas.',
            'discount' => 50,
            'type' => '$',
            'start_date' => '2024-12-01',
            'end_date' => '2024-12-31',
            'status' => true,
            'created_by' => 'admin'
        ]);

        Promotion::create([
            'name' => 'Ofertas de Primavera',
            'description' => 'Descuento del 10% en productos seleccionados de primavera.',
            'discount' => 10,
            'type' => '%',
            'start_date' => '2024-03-15',
            'end_date' => '2024-03-30',
            'status' => true,
            'created_by' => 'admin'
        ]);
    }
}
