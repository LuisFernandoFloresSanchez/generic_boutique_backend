<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $adminUser;
    protected $clientUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Crear usuario administrador
        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'status' => 1
        ]);

        // Crear usuario cliente
        $this->clientUser = User::factory()->create([
            'role' => 'client',
            'status' => 1
        ]);
    }

    /** @test */
    public function admin_can_access_sales_report()
    {
        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/sales?period=monthly');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'period',
                    'total_orders',
                    'total_revenue',
                    'average_order_value',
                    'sales_data'
                ]
            ]);
    }

    /** @test */
    public function non_admin_cannot_access_sales_report()
    {
        $response = $this->actingAs($this->clientUser, 'api')
            ->getJson('/api/admin/reports/sales?period=monthly');

        $response->assertStatus(403);
    }

    /** @test */
    public function sales_report_requires_period_parameter()
    {
        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/sales');

        $response->assertStatus(422);
    }

    /** @test */
    public function admin_can_access_best_selling_products_report()
    {
        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/best-selling-products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data'
            ]);
    }

    /** @test */
    public function admin_can_access_new_users_report()
    {
        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/new-users?period=monthly');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'period',
                    'total_new_users',
                    'growth_rate',
                    'users_data'
                ]
            ]);
    }

    /** @test */
    public function admin_can_access_frequent_users_report()
    {
        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/frequent-users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data'
            ]);
    }

    /** @test */
    public function admin_can_access_dashboard_summary()
    {
        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/dashboard-summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'period',
                    'total_orders',
                    'total_revenue',
                    'new_users',
                    'active_products',
                    'average_order_value',
                    'top_selling_product'
                ]
            ]);
    }

    /** @test */
    public function sales_report_with_actual_data()
    {
        // Crear órdenes de prueba
        $order1 = Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 100.00,
            'status' => 'Completed',
            'created_at' => now()->subDays(5)
        ]);

        $order2 = Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 200.00,
            'status' => 'Completed',
            'created_at' => now()->subDays(3)
        ]);

        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/sales?period=daily');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertEquals(2, $data['total_orders']);
        $this->assertEquals(300.00, $data['total_revenue']);
        $this->assertEquals(150.00, $data['average_order_value']);
    }

    /** @test */
    public function best_selling_products_with_actual_data()
    {
        // Crear productos y órdenes
        $product1 = Product::factory()->create(['name' => 'Product 1']);
        $product2 = Product::factory()->create(['name' => 'Product 2']);

        $order1 = Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'status' => 'Completed'
        ]);

        $order2 = Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'status' => 'Completed'
        ]);

        // Crear size_products para los productos
        $sizeProduct1 = \App\Models\SizeProduct::factory()->create([
            'product_id' => $product1->id,
            'price' => 100.00
        ]);

        $sizeProduct2 = \App\Models\SizeProduct::factory()->create([
            'product_id' => $product2->id,
            'price' => 50.00
        ]);

        // Crear productos de orden
        OrderProduct::factory()->create([
            'order_id' => $order1->id,
            'size_product_id' => $sizeProduct1->id,
            'quantity' => 2,
            'subtotal' => 200.00
        ]);

        OrderProduct::factory()->create([
            'order_id' => $order2->id,
            'size_product_id' => $sizeProduct1->id,
            'quantity' => 1,
            'subtotal' => 100.00
        ]);

        OrderProduct::factory()->create([
            'order_id' => $order2->id,
            'size_product_id' => $sizeProduct2->id,
            'quantity' => 1,
            'subtotal' => 50.00
        ]);

        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/best-selling-products');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('Product 1', $data[0]['product_name']);
        $this->assertEquals(3, $data[0]['total_quantity_sold']);
    }

    /** @test */
    public function new_users_report_with_actual_data()
    {
        // Crear usuarios de prueba
        User::factory()->create([
            'role' => 'client',
            'created_at' => now()->subDays(5)
        ]);

        User::factory()->create([
            'role' => 'client',
            'created_at' => now()->subDays(3)
        ]);

        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/new-users?period=daily');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertEquals(2, $data['total_new_users']);
    }

    /** @test */
    public function frequent_users_report_with_actual_data()
    {
        // Crear órdenes para el usuario cliente
        Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 100.00,
            'status' => 'Completed'
        ]);

        Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 200.00,
            'status' => 'Completed'
        ]);

        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/frequent-users');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($this->clientUser->name, $data[0]['user_name']);
        $this->assertEquals(2, $data[0]['total_orders']);
        $this->assertEquals(300.00, $data[0]['total_spent']);
    }

    /** @test */
    public function dashboard_summary_with_actual_data()
    {
        // Crear datos de prueba
        Product::factory()->create(['status' => 1]);
        Product::factory()->create(['status' => 1]);

        Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 100.00,
            'status' => 'Completed'
        ]);

        User::factory()->create([
            'role' => 'client',
            'created_at' => now()
        ]);

        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/dashboard-summary');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertEquals(1, $data['total_orders']);
        $this->assertEquals(100.00, $data['total_revenue']);
        $this->assertEquals(1, $data['new_users']);
        $this->assertEquals(2, $data['active_products']);
    }

    /** @test */
    public function reports_exclude_cancelled_orders()
    {
        // Crear orden cancelada
        Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 100.00,
            'status' => 'Cancelled'
        ]);

        // Crear orden completada
        Order::factory()->create([
            'user_id' => $this->clientUser->id,
            'total' => 200.00,
            'status' => 'Completed'
        ]);

        $response = $this->actingAs($this->adminUser, 'api')
            ->getJson('/api/admin/reports/sales?period=daily');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertEquals(1, $data['total_orders']);
        $this->assertEquals(200.00, $data['total_revenue']);
    }
}
