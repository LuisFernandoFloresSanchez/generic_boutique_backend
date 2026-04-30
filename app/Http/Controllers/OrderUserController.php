<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Mail\OrderConfirmation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class OrderUserController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/ordersClients",
     *     tags={"Pedidos clientes"},
     *     summary="Lista todos los pedidos con capacidades de filtrado y ordenamiento",
     *     description="Obtiene una lista paginada de pedidos realizados por los usuarios, con opciones para filtrar, ordenar y paginar los resultados.",
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="Filtrar pedidos por ID del usuario",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="order_date_from",
     *         in="query",
     *         description="Filtrar pedidos desde esta fecha (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="order_date_to",
     *         in="query",
     *         description="Filtrar pedidos hasta esta fecha (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="payment_method",
     *         in="query",
     *         description="Filtrar pedidos por método de pago",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrar pedidos por estado",
     *         required=false,
     *         @OA\Schema(type="string", enum={"Completed", "Pending", "Shipped", "Cancelled"})
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Criterios de ordenamiento (order_date, total, status, etc.)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"status", "order_date", "total"})
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="Orden de los resultados (asc o desc)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"})
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Número de página para la paginación",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Número de pedidos por página",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de pedidos",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="total_pages", type="integer", example=14),
     *             @OA\Property(property="total_items", type="integer", example=140),
     *             @OA\Property(
     *                 property="orders",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=12),
     *                     @OA\Property(property="order_date", type="string", format="date", example="2024-12-20"),
     *                     @OA\Property(property="shipping_address", type="string", example="123 Main St, City"),
     *                     @OA\Property(property="payment_method", type="string", example="Credit Card"),
     *                     @OA\Property(property="total", type="number", format="float", example=99.99),
     *                     @OA\Property(property="status", type="string", example="Pending"),
     *                     @OA\Property(property="tracking_number", type="string", example="TRK123456789"),
     *                     @OA\Property(property="tracking_name", type="string", example="Carrier Name"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2024-12-19T12:34:56Z"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-12-20T15:20:30Z"),
     *                     @OA\Property(property="user_email", type="string", example="user@example.com"),
     *                     @OA\Property(property="user_phone", type="string", example="1234567890"),
     *                     @OA\Property(property="estimated_delivery", type="string", format="date", example="2024-12-27", nullable=true),
     *                     @OA\Property(
     *                         property="order_products",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="product_id", type="integer", example=1001),
     *                             @OA\Property(property="product_name", type="string", example="Widget"),
     *                             @OA\Property(property="product_brand", type="string", example="BrandX"),
     *                             @OA\Property(property="quantity", type="integer", example=2),
     *                             @OA\Property(property="subtotal", type="number", format="float", example=199.98),
     *                             @OA\Property(
     *                                 property="images",
     *                                 type="array",
     *                                 @OA\Items(type="string", example="https://example.com/storage/images/products/1001_img1_color.png")
     *                             )
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error interno del servidor.")
     *         )
     *     )
     * )
     */

    public function index(Request $request)
    {
        // Allowed fields for sort_by
        $allowedSortFields = ['status', 'order_date', 'total'];

        // Allowed values for status filter
        $allowedStatusValues = ['Completed', 'Pending', 'Shipped', 'Cancelled', 'Entregado', "En tránsito", 'Cancelado', 'Preparando', 'Todos'];

        // Validate input
        $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'sort_by' => ['nullable', 'in:' . implode(',', $allowedSortFields)],
            'order' => ['nullable', 'in:asc,desc'],
            'status' => ['nullable', 'in:' . implode(',', $allowedStatusValues)],
        ]);

        // Initialize query with distinct orders
        $query = DB::table('orders')
            ->select(
                'orders.id',
                'orders.user_id',
                'orders.order_date',
                'orders.shipping_address',
                'orders.payment_method',
                'orders.subtotal',
                'orders.shipping_cost',
                'orders.total',
                'orders.status',
                'orders.tracking_number',
                'orders.tracking_name',
                'orders.estimated_delivery',
                'orders.created_at',
                'orders.updated_at',
                'users.email as user_email',
                'users.phone as user_phone'
            )
            ->distinct()
            ->leftJoin('users', 'orders.user_id', '=', 'users.id');

        // Apply user_id filter if provided
        if ($request->has('user_id')) {
            $query->where('orders.user_id', $request->input('user_id'));
        }

        // Apply status filter if provided
        if ($request->has('status')) {
            $status = $request->input('status');
            if ($status !== 'Todos') {
                $query->where('orders.status', $status);
            }
        }

        // Apply sorting
        $sortBy = $request->input('sort_by', 'order_date');
        $order = $request->input('order', 'desc');
        if (in_array($sortBy, $allowedSortFields)) {
            $query->orderBy($sortBy, $order);
        } else {
            $query->orderBy('orders.order_date', 'desc');
        }

        // Get pagination parameters
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 10);

        // Calculate total items (unique orders) before pagination
        $totalItems = $query->count('orders.id');

        // Get paginated orders
        $orders = $query->paginate($perPage, ['*'], 'page', $page);

        // Calculate total pages based on unique items
        $totalPages = ceil($totalItems / $perPage);

        // Prepare the response data
        $ordersData = [];

        foreach ($orders->items() as $order) {
            $orderProducts = $this->getOrderProducts($order->id);

            $ordersData[] = [
                'id' => $order->id,
                'user_id' => $order->user_id,
                'order_date' => $order->order_date,
                'shipping_address' => $order->shipping_address,
                'payment_method' => $order->payment_method,
                'subtotal' => $order->subtotal ?? 0,
                'shipping_cost' => $order->shipping_cost ?? 0,
                'total' => $order->total,
                'status' => $order->status,
                'tracking_number' => $order->tracking_number,
                'tracking_name' => $order->tracking_name,
                'estimated_delivery' => $order->estimated_delivery,
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
                'user_email' => $order->user_email,
                'user_phone' => $order->user_phone,
                'order_products' => $orderProducts,
            ];
        }

        // Return the paginated result with total pages and unique items
        return response()->json([
            'current_page' => $orders->currentPage(),
            'total_pages' => $totalPages,
            'total_items' => $totalItems,
            'orders' => $ordersData,
        ]);
    }

    /**
     * @OA\Schema(
     *     schema="OrderProduct",
     *     type="object",
     *     description="Detalle de un producto en un pedido",
     *     @OA\Property(property="product_id", type="integer", example=1001, description="ID del producto"),
     *     @OA\Property(property="product_name", type="string", example="Widget", description="Nombre del producto"),
     *     @OA\Property(property="product_brand", type="string", example="BrandX", description="Marca del producto"),
     *     @OA\Property(property="quantity", type="integer", example=2, description="Cantidad del producto en el pedido"),
     *     @OA\Property(property="subtotal", type="number", format="float", example=199.98, description="Subtotal del producto")
     * )
     */

    /**
     * @OA\Get(
     *     path="/api/ordersClients/{id}/products",
     *     tags={"Pedidos clientes"},
     *     summary="Obtiene los productos asociados a un pedido",
     *     description="Retorna la lista de productos en un pedido específico, incluyendo el ID, nombre, marca, cantidad y subtotal de cada producto.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID del pedido",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de productos en el pedido",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/OrderProduct")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Pedido no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Pedido no encontrado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error interno del servidor.")
     *         )
     *     )
     * )
     */

    private function getProductImages($productId)
    {
        $imageUrls = [];
        $imagePath = public_path('storage/images/products/');
        $files = File::files($imagePath);

        foreach ($files as $file) {
            if (preg_match('/^' . $productId . '_img\d+_(\w+)\.(png|jpg|jpeg)$/', $file->getFilename())) {
                $imageUrls[] = url('storage/images/products/' . $file->getFilename());
            }
        }

        return $imageUrls;
    }

    private function getProductImagesForEmail($productId, $color = null)
    {
        $imageUrls = [];
        $imagePath = public_path('storage/images/products/');
        
        if (!is_dir($imagePath)) {
            return $imageUrls;
        }

        $files = File::files($imagePath);
        $baseUrl = url('storage/images/products/') . '/';

        foreach ($files as $file) {
            $filename = $file->getFilename();
            
            // Si se proporciona un color específico, filtrar por ese color
            if ($color) {
                // Remover el # del color hex si existe
                $cleanColor = str_replace('#', '', $color);
                
                // Buscar imágenes que coincidan con el producto y color específico
                if (preg_match('/^' . $productId . '_img\d+_' . $cleanColor . '\.(png|jpg|jpeg)$/i', $filename)) {
                    $imageUrls[] = $baseUrl . $filename;
                }
            } else {
                // Si no hay color específico, traer todas las imágenes del producto
                if (preg_match('/^' . $productId . '_img\d+_(\w+)\.(png|jpg|jpeg)$/i', $filename)) {
                    $imageUrls[] = $baseUrl . $filename;
                }
            }
        }

        return $imageUrls;
    }

    private function getOrderProducts($orderId)
    {
        return DB::table('order_products')
            ->join('size_products', 'order_products.size_product_id', '=', 'size_products.id') // Aquí conectamos con color y size_id
            ->join('products', 'size_products.product_id', '=', 'products.id') // Para nombre y marca
            ->join('sizes', 'size_products.size_id', '=', 'sizes.id') // Aquí sacamos el nombre de la talla
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.brand as product_brand',
                'size_products.color',
                'size_products.colorName',
                'sizes.description as size_name',
                'order_products.quantity',
                'order_products.subtotal'
            )
            ->where('order_products.order_id', $orderId)
            ->get()
            ->map(function ($product) {
                $images = $this->getProductImages($product->product_id);
    
                return [
                    'product_id' => $product->product_id,
                    'product_name' => $product->product_name,
                    'product_brand' => $product->product_brand,
                    'color' => $product->color,
                    'colorName' => $product->colorName,
                    'size' => $product->size_name,
                    'quantity' => $product->quantity,
                    'subtotal' => $product->subtotal,
                    'images' => $images,
                ];
            })
            ->toArray();
    }


    /**
     * @OA\Get(
     *     path="/api/ordersClients/active",
     *     tags={"Pedidos clientes"},
     *     summary="Obtener detalles de las órdenes activas",
     *     description="Obtiene los detalles de las órdenes activas (Pending, Processing, Shipped). Las órdenes completadas o canceladas no se consideran activas.",
     *     @OA\Response(
     *         response=200,
     *         description="Detalles de las órdenes activas",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="orders", type="array", 
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=12),
     *                     @OA\Property(property="order_date", type="string", format="date", example="2024-12-20"),
     *                     @OA\Property(property="shipping_address", type="string", example="123 Main St, City"),
     *                     @OA\Property(property="payment_method", type="string", example="Credit Card"),
     *                     @OA\Property(property="total", type="number", format="float", example=99.99),
     *                     @OA\Property(property="status", type="string", example="Pending"),
     *                     @OA\Property(property="tracking_number", type="string", example="TRK123456789"),
     *                     @OA\Property(property="tracking_name", type="string", example="Carrier Name"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2024-12-19T12:34:56Z"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-12-20T15:20:30Z"),
     *                     @OA\Property(
     *                         property="order_products",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="product_id", type="integer", example=1001),
     *                             @OA\Property(property="product_name", type="string", example="Widget"),
     *                             @OA\Property(property="product_brand", type="string", example="BrandX"),
     *                             @OA\Property(property="quantity", type="integer", example=2),
     *                             @OA\Property(property="subtotal", type="number", format="float", example=199.98)
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error interno del servidor.")
     *         )
     *     )
     * )
     */
    public function getOrderActive()
    {
        // Set active order statuses
        $activeStatuses = ['Pending', 'Processing', 'Shipped'];

        // Get all active orders
        $orders = DB::table('orders')
            ->select(
                'orders.id',
                'orders.user_id',
                'orders.order_date',
                'orders.shipping_address',
                'orders.payment_method',
                'orders.total',
                'orders.status',
                'orders.tracking_number',
                'orders.tracking_name',
                'orders.created_at',
                'orders.updated_at',
                'users.email as user_email',
                'users.phone as user_phone'
            )
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->whereIn('orders.status', $activeStatuses) // Only orders with active status
            ->get();

        // Check if there are active orders
        if ($orders->isEmpty()) {
            return response()->json(['message' => 'No hay órdenes activas'], 404);
        }

        // Process and map active orders with your products
        $ordersData = $orders->map(function ($order) {
            $orderProducts = $this->getOrderProducts($order->id); // Get products from the order

            return [
                'id' => $order->id,
                'user_id' => $order->user_id,
                'order_date' => $order->order_date,
                'shipping_address' => $order->shipping_address,
                'payment_method' => $order->payment_method,
                'total' => $order->total,
                'status' => $order->status,
                'tracking_number' => $order->tracking_number,
                'tracking_name' => $order->tracking_name,
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
                'user_email' => $order->user_email,
                'user_phone' => $order->user_phone,
                'order_products' => $orderProducts,
            ];
        });

        return response()->json(['orders' => $ordersData]);
    }

    /**
     * @OA\Get(
     *     path="/api/ordersClients/favorites",
     *     tags={"Favoritos"},
     *     summary="Obtener productos favoritos del usuario autenticado",
     *     description="Retorna la lista de productos favoritos del usuario desde la wishlist.",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de productos favoritos",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="product_id", type="integer", example=1),
     *                 @OA\Property(property="product_name", type="string", example="Blusa"),
     *                 @OA\Property(property="brand", type="string", example="Zara")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autorizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="No autenticado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error interno del servidor.")
     *         )
     *     )
     * )
     */
    public function getFavoritePoducts()
    {
        $userId = auth()->id();

        if (!$userId) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        $favorites = DB::table('wish_list as w')
            ->join('products as p', 'w.product_id', '=', 'p.id')
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.brand'
            )
            ->where('w.user_id', $userId)
            ->where('w.status', 1)
            ->get();

        return response()->json($favorites);
    }

    /**
     * @OA\Post(
     *     path="/api/ordersClients/create",
     *     tags={"Pedidos clientes"},
     *     summary="Crear una nueva orden en el carrito",
     *     description="Endpoint para crear una orden a partir de los productos enviados desde el front-end. Requiere autenticación del usuario. Verifica stock disponible para los productos. Envía un email de confirmación al usuario con los detalles de la compra.",
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos necesarios para crear la orden",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"products", "payment_method", "delivery_address_id", "shipping_cost"},
     *             @OA\Property(
     *                 property="products",
     *                 type="array",
     *                 description="Arreglo de productos. Cada producto debe incluir el precio, la cantidad y el size_product_id.",
     *                 @OA\Items(
     *                     type="object",
     *                     required={"price", "quantity", "size_product_id"},
     *                     @OA\Property(property="price", type="number", format="float", example=29.99),
     *                     @OA\Property(property="quantity", type="integer", example=2),
     *                     @OA\Property(property="size_product_id", type="integer", example=5)
     *                 )
     *             ),
     *             @OA\Property(property="payment_method", type="integer", example=1),
     *             @OA\Property(property="delivery_address_id", type="integer", example=3, description="ID de la dirección de entrega del usuario"),
     *             @OA\Property(property="shipping_cost", type="number", format="float", example=150.00, description="Costo de envío seleccionado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Orden creada exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="order",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=123),
     *                 @OA\Property(property="user_id", type="integer", example=1),
     *                 @OA\Property(property="order_date", type="string", format="date-time", example="2025-03-13T17:42:51Z"),
     *                 @OA\Property(property="shipping_address", type="string", example="123 Calle Principal, Ciudad"),
     *                 @OA\Property(property="payment_method", type="integer", example=1),
     *                 @OA\Property(property="subtotal", type="number", format="float", example=59.98),
     *                 @OA\Property(property="shipping_cost", type="number", format="float", example=150.00),
     *                 @OA\Property(property="total", type="number", format="float", example=209.98),
     *                 @OA\Property(property="status", type="string", example="Pending"),
     *                 @OA\Property(property="tracking_number", type="string", example=""),
     *                 @OA\Property(property="tracking_name", type="string", example=""),
     *                 @OA\Property(property="estimated_delivery", type="string", format="date-time", nullable=true, example=null),
     *                 @OA\Property(property="delivery_address_id", type="integer", example=3),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2025-03-13T17:42:51Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2025-03-13T17:42:51Z")
     *             ),
     *             @OA\Property(property="email_status", type="string", example="sent", description="Estado del envío del email: 'sent' o 'failed'"),
     *             @OA\Property(property="email_message", type="string", example="Email de confirmación enviado exitosamente", description="Mensaje sobre el estado del email"),
     *             @OA\Property(property="email_error", type="string", example="Connection timeout", description="Detalle del error del email (solo si email_status es 'failed')", nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Stock insuficiente o producto no disponible",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Stock insuficiente o producto inactivo para el producto size_product_id 5")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autorizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Usuario no autenticado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dirección de entrega no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Dirección de entrega no encontrada.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error al crear la orden",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error al crear la orden"),
     *             @OA\Property(property="message", type="string", example="Detalles del error...")
     *         )
     *     )
     * )
     */
    public function createNewOrder(Request $request)
    {
        // Incrementar tiempo de ejecución para permitir envío de email
        set_time_limit(120); // 2 minutos
        
        $validated = $request->validate([
            'products' => 'required|array',
            'products.*.price' => 'required|numeric',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.size_product_id' => 'required|exists:size_products,id',
            'payment_method' => 'required|integer',
            'delivery_address_id' => 'required|exists:delivery_addresses,id',
            'shipping_cost' => 'required|numeric|min:0',
        ]);

        // Validar dirección de entrega
        $deliveryAddress = DB::table('delivery_addresses')->where('id', $validated['delivery_address_id'])->first();
        if (!$deliveryAddress) {
            return response()->json(['error' => 'Dirección de entrega no encontrada.'], 404);
        }

        $shippingAddress = $deliveryAddress->address . ', ' .$deliveryAddress->external_number . ', '   . $deliveryAddress->neighborhood . ', '   . $deliveryAddress->postal_code . ', '   . $deliveryAddress->state . ', '   . $deliveryAddress->city ;
        $products = $validated['products'];

        // Calcular subtotal de productos
        $subtotal = 0;
        foreach ($products as $product) {
            $isValid = $this->validate_size_product($product['size_product_id'], $product['quantity']);
            if (!$isValid) {
                return response()->json([
                    'error' => 'Stock insuficiente o producto inactivo para el producto size_product_id ' . $product['size_product_id']
                ], 400);
            }
            $subtotal += $product['price'] * $product['quantity'];
        }

        // Calcular total (subtotal + costo de envío)
        $shippingCost = $validated['shipping_cost'];
        $total = $subtotal + $shippingCost;

        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['error' => 'Usuario no autenticado'], 401);
        }

        try {
            DB::beginTransaction();

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $userId,
                'order_date' => now(),
                'shipping_address' => $shippingAddress,
                'payment_method' => $validated['payment_method'],
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'status' => 'Pendiente',
                'tracking_number' => '',
                'tracking_name' => '',
                'estimated_delivery' => null,
                'delivery_address_id' => $validated['delivery_address_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($products as $product) {
                DB::table('order_products')->insert([
                    'order_id' => $orderId,
                    'size_product_id' => $product['size_product_id'],
                    'quantity' => $product['quantity'],
                    'subtotal' => $product['price'] * $product['quantity'],
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Descontar stock para cada producto de la orden
            foreach ($products as $product) {
                $this->decrease_stock($product['size_product_id'], $product['quantity']);
            }

            DB::commit();

            // Obtener el email del usuario
            $user = DB::table('users')->where('id', $userId)->first();
            $userEmail = $user->email;

            // Obtener los productos de la orden para el email
            $orderProducts = $this->getOrderProductsDetails($orderId);

            // Obtener la orden completa
            $order = DB::table('orders')->where('id', $orderId)->first();

            // Intentar enviar email de confirmación (sin afectar la creación de la orden)
            $emailSent = false;
            $emailError = null;
            
            try {
                Mail::to($userEmail)->send(new OrderConfirmation($order, $orderProducts, $userEmail));
                $emailSent = true;
            } catch (\Exception $emailException) {
                $emailError = $emailException->getMessage();
                // Log del error del email para debugging
                Log::error('Error al enviar email de confirmación de orden', [
                    'order_id' => $orderId,
                    'user_email' => $userEmail,
                    'error' => $emailError
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al crear la orden',
                'message' => $e->getMessage()
            ], 500);
        }

        $order = DB::table('orders')->where('id', $orderId)->first();

        $response = [
            'success' => true,
            'order' => $order,
        ];

        // Agregar información sobre el estado del email
        if (!$emailSent) {
            $response['email_status'] = 'failed';
            $response['email_message'] = 'La orden se creó exitosamente, pero no se pudo enviar el email de confirmación';
            if ($emailError) {
                $response['email_error'] = $emailError;
            }
        } else {
            $response['email_status'] = 'sent';
            $response['email_message'] = 'Email de confirmación enviado exitosamente';
        }

        return response()->json($response, 201);
    }

    public function validate_size_product($size_product_id, $quantity)
    {
        $sizeProduct = DB::table('size_products')->where('id', $size_product_id)->first();

        if (!$sizeProduct) {
            return false;
        }

        if ($sizeProduct->status == 0) {
            return false;
        }

        if ($sizeProduct->stock < $quantity) {
            return false;
        }

        return true; // Producto existe, está activo y tiene suficiente stock
    }

    public function decrease_stock($size_product_id, $quantity)
    {
        DB::table('size_products')
            ->where('id', $size_product_id)
            ->decrement('stock', $quantity); // Restar la cantidad del stock
    }

    /**
     * @OA\Post(
     *     path="/api/ordersClients/favorites/{id}",
     *     tags={"Favoritos"},
     *     summary="Marcar o desmarcar un producto como favorito",
     *     description="Este endpoint permite alternar el estado de favorito de un producto para el cliente autenticado. Si el producto ya estaba marcado como favorito, se desmarca; si no lo estaba, se marca como favorito.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del producto a marcar o desmarcar como favorito",
     *         @OA\Schema(type="integer", example=42)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Producto agregado a favoritos.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autorizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Usuario no autenticado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error al actualizar favoritos",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error al actualizar favoritos."),
     *             @OA\Property(property="message", type="string", example="Detalles del error...")
     *         )
     *     )
     * )
     */
    public function toggleFavoriteProduct($id, Request $request)
    {
        $userId = auth()->id();

        if (!$userId) {
            return response()->json(['error' => 'Usuario no autenticado'], 401);
        }

        $favorite = Favorite::where('user_id', $userId)
            ->where('product_id', $id)
            ->first();

        DB::beginTransaction();

        try {
            if ($favorite) {
                $favorite->status = !$favorite->status;
                $favorite->save();

                $message = $favorite->status
                    ? 'Producto marcado como favorito.'
                    : 'Producto eliminado de favoritos.';
            } else {
                Favorite::create([
                    'product_id' => $id,
                    'user_id' => $userId,
                    'status' => 1
                ]);

                $message = 'Producto agregado a favoritos.';
            }

            DB::commit();

            $newFavorites = DB::table('wish_list as w')
                ->join('products as p', 'w.product_id', '=', 'p.id')
                ->leftJoin('size_products as sp', 'p.id', '=', 'sp.product_id')
                ->leftJoin('sizes as s', 'sp.size_id', '=', 's.id')
                ->select(
                    'p.id as product_id',
                    'p.name as product_name',
                    'p.brand',
                    DB::raw('MIN(sp.price) as price'),
                    'sp.description',
                    DB::raw('GROUP_CONCAT(DISTINCT s.name SEPARATOR ", ") as sizes'),
                    'w.status'
                )
                ->where('w.user_id', $userId)
                ->where('w.status', 1)
                ->groupBy('p.id', 'p.name', 'p.brand', 'sp.description', 'w.status')
                ->get();

            // Para cada producto, se adjuntan las imágenes y se formatea el listado de tallas:
            $newFavorites = $newFavorites->map(function ($product) {
                // Se obtienen las imágenes mediante la función helper
                $product->images = $this->getProductImages($product->product_id);
                // Convertir el string de tallas en un arreglo (si existen)
                $product->sizes = $product->sizes ? explode(", ", $product->sizes) : [];
                return $product;
            });

            return response()->json($newFavorites, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al actualizar favoritos.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function getFirstProductImage($productId, $color = null)
    {
        $imagePath = public_path('storage/images/products/');

        if (!is_dir($imagePath)) {
            return null;
        }

        $files = File::files($imagePath);

        // Si se proporciona un color, sanitizarlo como en ProductController
        if ($color) {
            $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $color);

            // Buscar específicamente img1 con el color
            foreach ($files as $file) {
                if (preg_match('/^' . $productId . '_img1_' . $sanitizedColor . '\.(png|jpg|jpeg)$/i', $file->getFilename())) {
                    return url('storage/images/products/' . $file->getFilename());
                }
            }

            // Si no encuentra img1, buscar cualquier imagen con ese color
            foreach ($files as $file) {
                if (preg_match('/^' . $productId . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/i', $file->getFilename())) {
                    return url('storage/images/products/' . $file->getFilename());
                }
            }
        }

        // Si no se proporciona color o no se encuentra con color, buscar cualquier imagen del producto
        // Buscar específicamente img1
        foreach ($files as $file) {
            if (preg_match('/^' . $productId . '_img1_(\w+)\.(png|jpg|jpeg)$/i', $file->getFilename())) {
                return url('storage/images/products/' . $file->getFilename());
            }
        }

        // Si no encuentra img1, buscar la primera imagen disponible
        foreach ($files as $file) {
            if (preg_match('/^' . $productId . '_img\d+_(\w+)\.(png|jpg|jpeg)$/i', $file->getFilename())) {
                return url('storage/images/products/' . $file->getFilename());
            }
        }

        return null;
    }
    private function getOrderProductsDetails($orderId)
    {
        return DB::table('order_products')
            ->join('size_products', 'order_products.size_product_id', '=', 'size_products.id')
            ->join('products', 'size_products.product_id', '=', 'products.id')
            ->join('sizes', 'size_products.size_id', '=', 'sizes.id')
            ->select(
                'size_products.id as size_product_id',
                'products.id as product_id',
                'products.name as product_name',
                'products.brand as product_brand',
                'order_products.quantity',
                'order_products.subtotal',
                'sizes.description as size',
                'size_products.color as color_hex',
                'size_products.colorName as color'
            )
            ->where('order_products.order_id', $orderId)
            ->get()
            ->map(function ($product) {
                // Obtener todas las imágenes del producto para email
                $images = $this->getProductImagesForEmail($product->product_id, $product->color_hex);
                $firstImage = !empty($images) ? $images[0] : null;

                return [
                    'size_product_id' => $product->size_product_id,
                    'product_id' => $product->product_id,
                    'product_name' => $product->product_name,
                    'product_brand' => $product->product_brand,
                    'quantity' => $product->quantity,
                    'subtotal' => $product->subtotal,
                    'size' => $product->size,
                    'color_hex' => $product->color_hex,
                    'color' => $product->color,
                    'image' => $firstImage, // Solo la primera imagen con URL absoluta
                    'images' => $images, // Todas las imágenes disponibles
                ];
            })
            ->toArray();
    }
    /**
     * @OA\Get(
     *     path="/api/ordersClients/{id}",
     *     tags={"Pedidos clientes"},
     *     summary="Obtiene los detalles de un pedido específico",
     *     description="Retorna los detalles completos de un pedido específico por su ID, incluyendo productos, información de seguimiento, subtotal, costo de envío y estado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID del pedido a consultar",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Detalles del pedido",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="user_id", type="integer", example=12),
     *             @OA\Property(property="order_date", type="string", format="date", example="2024-12-20"),
     *             @OA\Property(property="shipping_address", type="string", example="123 Main St, City"),
     *             @OA\Property(property="payment_method", type="string", example="Credit Card"),
     *             @OA\Property(property="subtotal", type="number", format="float", example=199.98, description="Subtotal de productos sin envío"),
     *             @OA\Property(property="shipping_cost", type="number", format="float", example=150.00, description="Costo de envío"),
     *             @OA\Property(property="total", type="number", format="float", example=349.98, description="Total incluyendo envío"),
     *             @OA\Property(property="status", type="string", example="Pending"),
     *             @OA\Property(property="tracking_number", type="string", example="TRK123456789"),
     *             @OA\Property(property="tracking_name", type="string", example="Carrier Name"),
     *             @OA\Property(property="created_at", type="string", format="date-time", example="2024-12-19T12:34:56Z"),
     *             @OA\Property(property="updated_at", type="string", format="date-time", example="2024-12-20T15:20:30Z"),
     *             @OA\Property(property="user_email", type="string", example="user@example.com"),
     *             @OA\Property(property="user_phone", type="string", example="1234567890"),
     *             @OA\Property(property="estimated_delivery", type="string", format="date", example="2024-12-27", nullable=true),
     *             @OA\Property(
     *                 property="order_products",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="size_product_id", type="integer", example=1001),
     *                     @OA\Property(property="product_id", type="integer", example=1001),
     *                     @OA\Property(property="product_name", type="string", example="Widget"),
     *                     @OA\Property(property="product_brand", type="string", example="BrandX"),
     *                     @OA\Property(property="quantity", type="integer", example=2),
     *                     @OA\Property(property="subtotal", type="number", format="float", example=199.98),
     *                     @OA\Property(property="size", type="string", example="M"),
     *                     @OA\Property(property="color_hex", type="string", example="#ff0000"),
     *                     @OA\Property(property="color", type="string", example="Rojo"),
     *                     @OA\Property(property="image", type="string", example="https://example.com/storage/images/products/1001_img1_color.png", nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Pedido no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Pedido no encontrado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error interno del servidor.")
     *         )
     *     )
     * )
     */
    public function show($id)
    {
        // Obtener la orden con unión a la tabla de usuarios para obtener información del cliente
        $order = DB::table('orders')
            ->select(
                'orders.id',
                'orders.user_id',
                'orders.order_date',
                'orders.shipping_address',
                'orders.payment_method',
                'orders.subtotal',
                'orders.shipping_cost',
                'orders.total',
                'orders.status',
                'orders.tracking_number',
                'orders.tracking_name',
                'orders.estimated_delivery',
                'orders.created_at',
                'orders.updated_at',
                'users.email as user_email',
                'users.phone as user_phone'
            )
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->where('orders.id', $id)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Pedido no encontrado'], 404);
        }

        // Obtener los productos de la orden
        $orderProducts = $this->getOrderProductsDetails($id);

        // Preparar la respuesta
        $response = [
            'id' => $order->id,
            'user_id' => $order->user_id,
            'order_date' => $order->order_date,
            'shipping_address' => $order->shipping_address,
            'payment_method' => $order->payment_method,
            'subtotal' => $order->subtotal,
            'shipping_cost' => $order->shipping_cost,
            'total' => $order->total,
            'status' => $order->status,
            'tracking_number' => $order->tracking_number,
            'tracking_name' => $order->tracking_name,
            'estimated_delivery' => $order->estimated_delivery,
            'created_at' => $order->created_at,
            'updated_at' => $order->updated_at,
            'user_email' => $order->user_email,
            'user_phone' => $order->user_phone,
            'order_products' => $orderProducts,
        ];

        return response()->json($response);
    }

}
