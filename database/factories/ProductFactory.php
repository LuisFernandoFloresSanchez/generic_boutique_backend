<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fábrica para generar datos falsos del modelo Product.
 */
class ProductFactory extends Factory
{
    // Especifica el modelo asociado a la fábrica.
    protected $model = Product::class;

    /**
     * Define los atributos predeterminados para el modelo.
     */
    public function definition()
    {
        return [
            'name' => $this->faker->word,
            'description' => $this->faker->text,
            'price' => $this->faker->randomFloat(2, 1, 1000),
            'stock' => $this->faker->numberBetween(0, 100),
            'status' => $this->faker->boolean,
            'created_at' => $this->faker->date,
            'updated_at' => $this->faker->date,
        ];
    }
}

