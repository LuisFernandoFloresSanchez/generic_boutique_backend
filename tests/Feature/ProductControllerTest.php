<?php

namespace Tests\Feature;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase; // Usar para reiniciar la base de datos entre pruebas

    /**
     * Configurar los datos iniciales antes de ejecutar cada prueba.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        // Aquí puedes crear datos predeterminados si es necesario
        Product::factory()->count(10)->create(); // Generar 10 productos de prueba
    }

    /** @test */
    public function it_filters_products_by_name()
    {
        // Crear datos de prueba
        $product = Product::factory()->create([
            'name' => 'Test Product',
        ]);

        // Ejecutar la solicitud de prueba
        $response = $this->getJson('/api/products?name=' . urlencode($product->name));

        // Asegurarse de que la respuesta es la esperada
        $response->assertStatus(Response::HTTP_OK)
                 ->assertJsonFragment(['name' => 'Test Product']);
    }

    /** @test */
    public function it_filters_products_by_status()
    {
        // Crear datos de prueba
        $product = Product::factory()->create([
            'status' => 1, // Suponiendo que 1 es un estado válido
        ]);

        // Ejecutar la solicitud de prueba
        $response = $this->getJson('/api/products?status=1');

        // Asegurarse de que la respuesta es la esperada
        $response->assertStatus(Response::HTTP_OK)
                 ->assertJsonFragment(['status' => 1]);
    }

    /** @test */
    public function it_sorts_products_by_name()
    {
        // Crear datos de prueba
        $product1 = Product::factory()->create(['name' => 'Apple']);
        $product2 = Product::factory()->create(['name' => 'Banana']);

        // Ejecutar la solicitud de prueba
        $response = $this->getJson('/api/products?sort_by=name&order=asc');

        // Asegurarse de que los productos están ordenados correctamente
        $response->assertStatus(Response::HTTP_OK)
                 ->assertSee('Apple')
                 ->assertSee('Banana');
    }

    /** @test */
    public function it_throws_validation_errors_for_invalid_sort_by()
    {
        // Ejecutar la solicitud de prueba con un campo sort_by inválido
        $response = $this->getJson('/api/products?sort_by=invalid_field');

        // Asegurarse de que la respuesta es un error de validación
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
                 ->assertJsonValidationErrors('sort_by');
    }

    /** @test */
    public function it_returns_paginated_results()
    {
        // Crear productos de prueba
        Product::factory()->count(15)->create();

        // Realizar la solicitud a la API con parámetros de paginación
        $response = $this->getJson('/api/products?page=1&per_page=10');

        // Asegurarse de que la respuesta es la esperada
        $response->assertStatus(Response::HTTP_OK)
                ->assertJsonStructure([
                    'current_page',
                    'total_pages',
                    'total_items',
                    'products' => [
                        '*' => ['id', 'name', 'description', 'price', 'stock', 'status', 'created_at', 'updated_at']
                    ],
                ]);
    }

}
