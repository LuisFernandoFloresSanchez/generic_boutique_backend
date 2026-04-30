<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/orders",
     *     tags={"Pedidos"},
     *     summary="Lista todos los pedidos con capacidades de filtrado y ordenamiento",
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
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Criterios de ordenamiento (order_date, total, status, etc.)",
     *         required=false,
     *         @OA\Schema(type="string")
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
     *             @OA\Property(
     *                 property="current_page",
     *                 type="integer",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="total_pages",
     *                 type="integer",
     *                 example=14
     *             ),
     *             @OA\Property(
     *                 property="total_items",
     *                 type="integer",
     *                 example=140
     *             ),
     *             @OA\Property(property="orders", ref="#/components/schemas/Order")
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

        // Validate input
        $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'sort_by' => ['nullable', 'in:' . implode(',', $allowedSortFields)],
            'order' => ['nullable', 'in:asc,desc'],
        ]);

        // Initialize query with distinct orders
        $query = DB::table('orders')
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
            ->distinct()
            ->leftJoin('users', 'orders.user_id', '=', 'users.id');

        // Apply user_id filter if provided
        if ($request->has('user_id')) {
            $query->where('orders.user_id', $request->input('user_id'));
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
     * @OA\Get(
     *     path="/api/orders/{id}",
     *     tags={"Pedidos"},
     *     summary="Obtener detalles de un pedido específico",
     *     description="Recupera todos los detalles de un pedido incluyendo sus productos",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del pedido a recuperar",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Detalles del pedido recuperado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="user_id", type="integer"),
     *             @OA\Property(property="order_date", type="string", format="date-time"),
     *             @OA\Property(property="shipping_address", type="string"),
     *             @OA\Property(property="payment_method", type="string"),
     *             @OA\Property(property="total", type="number", format="float"),
     *             @OA\Property(property="status", type="string"),
     *             @OA\Property(property="tracking_number", type="string"),
     *             @OA\Property(property="tracking_name", type="string"),
     *             @OA\Property(property="created_at", type="string", format="date-time"),
     *             @OA\Property(property="updated_at", type="string", format="date-time"),
     *             @OA\Property(property="user_email", type="string"),
     *             @OA\Property(property="user_phone", type="string"),
     *             @OA\Property(
     *                 property="order_products",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="product_id", type="integer"),
     *                     @OA\Property(property="product_name", type="string"),
     *                     @OA\Property(
     *                         property="colors",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="color", type="string"),
     *                             @OA\Property(
     *                                 property="images",
     *                                 type="array",
     *                                 @OA\Items(type="string")
     *                             ),
     *                             @OA\Property(
     *                                 property="sizes",
     *                                 type="array",
     *                                 @OA\Items(
     *                                     type="object",
     *                                     @OA\Property(property="sizeProductId", type="integer"),
     *                                     @OA\Property(property="size_name", type="string"),
     *                                     @OA\Property(property="price", type="number"),
     *                                     @OA\Property(property="quantity", type="integer"),
     *                                     @OA\Property(property="subtotal", type="number")
     *                                 )
     *                             )
     *                         )
     *                     )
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
     *     )
     * )
     */
    public function show($id)
    {
        $order = DB::table('orders')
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
                'users.name as user_name',
                'users.phone as user_phone'
            )
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->where('orders.id', $id)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Pedido no encontrado'], 404);
        }

        $orderProducts = $this->getOrderProducts($id);

        $response = [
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
            'user_name' => $order->user_name,
            'user_phone' => $order->user_phone,
            'order_products' => $orderProducts
        ];
        return response()->json($response, 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/orders/{id}",
     *     tags={"Pedidos"},
     *     summary="Actualizar detalles de envío y estado de un pedido",
     *     description="Actualiza el estado, servicio de mensajería, número de guía y fecha estimada de entrega. Para cambiar solo el estado a 'Preparando', los demás campos pueden enviarse vacíos. Envía automáticamente un email de notificación al usuario con el nuevo estado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del pedido a actualizar",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="Preparando", description="Estado del pedido"),
     *             @OA\Property(property="tracking_name", type="string", example="", description="Nombre del servicio de mensajería (puede estar vacío)"),
     *             @OA\Property(property="tracking_number", type="string", example="", description="Número de guía (puede estar vacío)"),
     *             @OA\Property(property="estimated_delivery", type="string", format="date-time", example="", description="Fecha estimada de entrega (puede estar vacío)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Pedido actualizado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Pedido actualizado exitosamente"),
     *             @OA\Property(property="order", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Pedido no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Pedido no encontrado")
     *         )
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:Cancelado,Entregado,En tránsito,Pendiente,Preparando',
            'tracking_name' => 'nullable|string|max:50',
            'tracking_number' => 'nullable|string|max:100',
            'estimated_delivery' => 'nullable|date_format:Y-m-d H:i:s'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            $order = DB::table('orders')->where('id', $id)->first();

            if (!$order) {
                return response()->json(['error' => 'Pedido no encontrado'], 404);
            }

            // Preparar datos para actualizar - siempre asegurar que no sean NULL
            $updateData = [
                'status' => $request->status,
                'updated_at' => now(),
            ];

            // Solo actualizar los campos que vienen en el request
            if ($request->has('tracking_name')) {
                // Si viene vacío o null, usar string vacío; si tiene valor, usar ese valor
                $updateData['tracking_name'] = $request->tracking_name ?: '';
            }

            if ($request->has('tracking_number')) {
                // Si viene vacío o null, usar string vacío; si tiene valor, usar ese valor
                $updateData['tracking_number'] = $request->tracking_number ?: '';
            }

            if ($request->has('estimated_delivery')) {
                // Para estimated_delivery, si viene vacío, usar null (este campo sí puede ser null)
                $updateData['estimated_delivery'] = $request->estimated_delivery ?: null;
            }

            DB::table('orders')
                ->where('id', $id)
                ->update($updateData);

            DB::commit();

            // Obtener la orden actualizada y el usuario
            $updatedOrder = DB::table('orders')
                ->leftJoin('users', 'orders.user_id', '=', 'users.id')
                ->select('orders.*', 'users.email as user_email')
                ->where('orders.id', $id)
                ->first();

            // Enviar email de actualización de estado
            if ($updatedOrder && $updatedOrder->user_email) {
                Mail::to($updatedOrder->user_email)->send(new OrderStatusUpdate(
                    $updatedOrder,
                    $updatedOrder->user_email,
                    $request->status,
                    $updateData['tracking_name'] ?? null,
                    $updateData['tracking_number'] ?? null
                ));
            }

            $orderProducts = $this->getOrderProducts($id);

            $updatedOrderWithProducts = (array) $updatedOrder;
            $updatedOrderWithProducts['order_products'] = $orderProducts;

            return response()->json([
                'message' => 'Pedido actualizado exitosamente',
                'order' => $updatedOrderWithProducts
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al actualizar el pedido',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    private function getOrderProducts($orderId)
    {
        $products = DB::table('order_products')
            ->join('size_products', 'order_products.size_product_id', '=', 'size_products.id')
            ->join('products', 'size_products.product_id', '=', 'products.id')
            ->join('sizes', 'size_products.size_id', '=', 'sizes.id')
            ->where('order_products.order_id', $orderId)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'size_products.color',
                'size_products.colorName',
                'sizes.description as size_name',
                'size_products.price',
                'order_products.quantity',
                'order_products.subtotal',
                'size_products.id as sizeProductId'
            )
            ->get();

        $groupedProducts = [];

        foreach ($products as $product) {
            if (!isset($groupedProducts[$product->product_id])) {
                $groupedProducts[$product->product_id] = [
                    'product_id' => $product->product_id,
                    'product_name' => $product->product_name,
                    'colors' => [],
                ];
            }

            if (!isset($groupedProducts[$product->product_id]['colors'][$product->color])) {
                $groupedProducts[$product->product_id]['colors'][$product->color] = [
                    'color' => $product->color,
                    'colorName' => $product->colorName,
                    'sizes' => [],
                    'images' => $this->getProductImages($product->product_id, $product->color),
                ];
            }

            $groupedProducts[$product->product_id]['colors'][$product->color]['sizes'][] = [
                'sizeProductId' => $product->sizeProductId,
                'size_name' => $product->size_name,
                'price' => $product->price,
                'quantity' => $product->quantity,
                'subtotal' => $product->subtotal,
            ];
        }

        // Convert associative arrays to indexed arrays
        $result = [];
        foreach ($groupedProducts as $product) {
            $product['colors'] = array_values($product['colors']);
            foreach ($product['colors'] as &$color) {
                $color['sizes'] = array_values($color['sizes']);
            }
            $result[] = $product;
        }

        return $result;
    }

    private function getProductImages($productId, $color)
    {
        $imageUrls = [];
        $imagePath = public_path('storage/images/products/');
        $files = File::files($imagePath);

        foreach ($files as $file) {
            $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $color);
            if (preg_match('/^' . $productId . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                $imageUrls[] = url('storage/images/products/' . $file->getFilename());
            }
        }

        return $imageUrls;
    }

}
