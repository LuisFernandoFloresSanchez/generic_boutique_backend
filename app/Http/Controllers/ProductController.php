<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CategoryProduct;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Size;
use App\Models\SizeProduct;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Tag(
 *     name="Productos",
 *     description="Endpoints de productos"
 * )
 */
class ProductController extends Controller
{
    /**
     * Validar el tamaño de una imagen base64
     * @param string $base64Image
     * @param int $maxSizeMB
     * @return bool
     */
    private function validateBase64ImageSize($base64Image, $maxSizeMB = 20)
    {
        // Remover el prefijo data:image/ si existe
        $imageData = $base64Image;
        if (strpos($base64Image, 'data:image/') !== false) {
            $imageParts = explode(',', $base64Image);
            if (count($imageParts) >= 2) {
                $imageData = $imageParts[1];
            }
        }

        // Calcular el tamaño en bytes
        $sizeInBytes = strlen($imageData) * 0.75; // Factor de conversión base64
        $maxSizeBytes = $maxSizeMB * 1024 * 1024; // Convertir MB a bytes

        return $sizeInBytes <= $maxSizeBytes;
    }

    /**
     * Lists all products with filtering and sorting capabilities.
     * 
     */
    /**
     * @OA\Get(
     *     path="/api/products",
     *     tags={"Productos"},
     *     summary="Lista todos los productos con capacidades de filtrado y ordenamiento",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filtrar productos por nombre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="brand",
     *         in="query",
     *         description="Filtrar por marca del producto",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrar productos por estado (true para activo [1], false para inactivo [0])",
     *         required=false,
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Parameter(
     *         name="category_id",
     *         in="query",
     *         description="Filtrar productos por ID de categoría",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="created_from",
     *         in="query",
     *         description="Filtrar productos creados desde esta fecha (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="created_to",
     *         in="query",
     *         description="Filtrar productos creados hasta esta fecha (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Criterios de ordenamiento (status, category, created_at, stock, name, brand). Por defecto: created_at",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="Orden de los resultados (asc o desc). Por defecto: desc (más nuevo primero)",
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
     *         description="Número de productos por página",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *   @OA\Response(
     *         response=200,
     *         description="Lista de productos",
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
     *             @OA\Property(property="product", ref="#/components/schemas/Product")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="error",
     *                 type="string",
     *                 example="Error interno del servidor."
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        // Allowed fields for sort_by
        $allowedSortFields = ['status', 'category', 'created_at', 'stock', 'name', 'brand'];

        // Validate input
        $request->validate([
            'created_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:created_to'],
            'created_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:created_from'],
            'sort_by' => ['nullable', 'in:' . implode(',', $allowedSortFields)],
        ]);

        // Initialize query
        $query = DB::table('products')
            ->select(
                'products.id',
                'products.name',
                'products.brand',
                'products.status',
                'products.created_by',
                'products.created_at',
                'products.updated_by',
                'products.updated_at',
                DB::raw('(SELECT SUM(stock) FROM size_products WHERE size_products.product_id = products.id AND size_products.status = 1) as total_stock')
            )
            ->leftJoin('size_products', 'products.id', '=', 'size_products.product_id')
            // ->where('products.status', 1)
            ->groupBy(
                'products.id',
                'products.name',
                'products.brand',
                'products.status',
                'products.created_by',
                'products.created_at',
                'products.updated_by',
                'products.updated_at'
            );

        // Apply filters
        if ($request->has('name')) {
            $query->where('products.name', 'like', '%' . $request->input('name') . '%');
        }

        if ($request->has('brand')) {
            $query->where('products.brand', 'like', '%' . $request->input('brand') . '%');
        }

        // Lógica ajustada para el filtro de status
        if ($request->has('status')) {
            $status = $request->input('status');

            // Convertir "false"/"true" a 0 y 1 respectivamente
            if ($status === 'false' || $status === '0') {
                $query->where('products.status', 0);
            } elseif ($status === 'true' || $status === '1') {
                $query->where('products.status', 1);
            }
        }
        if ($request->has('category_id')) {
            $categoryId = $request->input('category_id');
            $query->leftJoin('category_products', 'products.id', '=', 'category_products.product_id')
                  ->where('category_products.category_id', $categoryId)
                  ->where('category_products.status', 1);
        }

        if ($request->has('created_from')) {
            $query->whereDate('products.created_at', '>=', $request->input('created_from'));
        }

        if ($request->has('created_to')) {
            $query->whereDate('products.created_at', '<=', $request->input('created_to'));
        }

        // Apply sorting
        $sortBy = $request->input('sort_by', 'products.created_at');
        $order = $request->input('order', 'desc');

        if ($sortBy === 'category') {
            // Order by category name - solo si hay join con category_products
            if ($request->has('category_id')) {
                $query->orderBy('category_products.category_id', $order);
            } else {
                $query->orderBy('products.created_at', $order);
            }
        } elseif ($sortBy === 'stock') {
            $query->orderBy('total_stock', $order);
        } else {
            $query->orderBy($sortBy, $order);
        }

        // Get pagination parameters
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 10);

        // Pagination
        $products = $query->paginate($perPage, ['*'], 'page', $page);

        // Prepare the response data
        $productsData = $products->items();

        foreach ($productsData as &$product) {

            // Categories
            $categoryProducts = DB::table('category_products')
                ->join('categories', 'category_products.category_id', '=', 'categories.id')
                ->where('category_products.product_id', $product->id)
                ->where('category_products.status', 1)
                ->select(
                    'category_products.id as categoryProductId',
                    'category_products.category_id',
                    'categories.name as category',
                    'category_products.created_at',
                    'category_products.updated_at'
                )
                ->get();

            $categories = [];
            foreach ($categoryProducts as $categoryProduct) {
                $categories[] = [
                    'categoryProductId' => $categoryProduct->categoryProductId,
                    'category_id' => $categoryProduct->category_id,
                    'category' => $categoryProduct->category,
                    'created_at' => $categoryProduct->created_at,
                    'updated_at' => $categoryProduct->updated_at,
                ];
            }
            $product->categories = $categories;

            // Attributes grouped by color
            $sizeProducts = DB::table('size_products')
                ->join('sizes', 'size_products.size_id', '=', 'sizes.id')
                ->where('size_products.product_id', $product->id)
                ->where('size_products.status', 1)
                ->select(
                    'size_products.description',
                    'size_products.color',
                    'size_products.colorName',
                    'size_products.id as sizeProductId',
                    'size_products.size_id',
                    'sizes.description as size',
                    'size_products.price',
                    'size_products.stock',
                    'size_products.created_at',
                    'size_products.updated_at'
                )
                ->get()
                ->groupBy('color'); // Group by color

            $attributes = [];

            foreach ($sizeProducts as $color => $sizes) {
                $sizesArray = [];
                foreach ($sizes as $size) {
                    $sizesArray[] = [
                        'sizeProductId' => $size->sizeProductId,
                        'size_id' => $size->size_id,
                        'size' => $size->size,  // Obtained from sizes table
                        'description' => $size->description,
                        'price' => $size->price,
                        'stock' => $size->stock,
                        'colorName' => $size->colorName,
                        'created_at' => $size->created_at,
                        'updated_at' => $size->updated_at,
                    ];
                }

                // Generate URLs for images based on color
                $imageUrls = [];
                $imagePath = public_path('storage/images/products/');
                $files = File::files($imagePath);

                $imageCount = 1; // Image counter for naming
                foreach ($files as $file) {
                    // Look for images following the naming pattern "(product_id)_img(n)_(color)" for .png files
                    if (preg_match('/^' . $product->id . '_img\d+_' . preg_replace('/[^a-zA-Z0-9]/', '', $color) . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                        // Generar la URL pública para la imagen
                        $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                        $imageCount++; // Incrementa el contador de imágenes si hay múltiples imágenes para el mismo color
                    }
                }

                // Add color attribute with sizes and images
                $attributes[] = [
                    'color' => $color,
                    'colorName' => $sizes->first()->colorName,
                    'images' => $imageUrls,
                    'sizes' => $sizesArray,
                ];
            }

            $product->attributes = $attributes;
        }

        // Return the paginated result
        return response()->json([
            'current_page' => $products->currentPage(),
            'total_pages' => $products->lastPage(),
            'total_items' => $products->total(),
            'products' => $productsData,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/products",
     *     summary="Crear un nuevo producto",
     *     description="Crea un nuevo producto con atributos y lo asigna a una categoría.",
     *     tags={"Productos"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para el nuevo producto, incluyendo las imágenes",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre del producto",
     *                 example="Producto A"
     *             ),
     *             @OA\Property(
     *                 property="brand",
     *                 type="string",
     *                 description="Marca del producto (opcional)",
     *                 example="Marca X",
     *                 nullable=true
     *             ),
     *             @OA\Property(
     *                 property="status",
     *                 type="integer",
     *                 description="Estado del producto (0: inactivo, 1: activo)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="categories",
     *                 type="array",
     *                 description="Arreglo de IDs de nuevas categorías para asociar al producto",
     *                 @OA\Items(
     *                     type="integer",
     *                     example=3
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="attributes",
     *                 type="array",
     *                 description="Arreglo de atributos para el producto como color, arreglo de imagenes por color, arreglo de tallas con precio, stock y talla",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="color", type="string", example="#FF0000"),
     *                     @OA\Property(property="colorName", type="string", example="Rojo"),
     *                     @OA\Property(
     *                         property="images",
     *                         type="array",
     *                         description="Arreglo de imágenes en formato base64 para agregar al producto por color",
     *                          @OA\Items(
     *                              type="string",
     *                              format="byte",
     *                              example="iVBORw0KGgoAAAANSUhEUgAA..."
     *                          )
     *                     ),
     *                     @OA\Property(
     *                         property="sizes",
     *                         type="array",
     *                         description="Arreglo de las tallas",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="description", type="string", description="Descripción del producto", example="Descripción del Producto A"),
     *                             @OA\Property(property="size", type="string", example="M"),
     *                             @OA\Property(property="price", type="number", format="float", example=99.99),
     *                             @OA\Property(property="stock", type="integer", example=50)
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Producto creado con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Producto creado con éxito."),
     *             @OA\Property(property="product", ref="#/components/schemas/Product")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Error de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Error de validación"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Error interno del servidor")
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        Log::debug($request->all());

        // Verificar si los atributos están presentes en el request
        if (!$request->has('attributes')) {
            return response()->json(['error' => 'No se encontraron atributos en el request.'], 400);
        }

        // Obtener los atributos y las categorias del request
        $attributes = $request->input('attributes');
        $categories = $request->input('categories');

        // Validar los datos básicos de entrada
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:products,name',
            'brand' => 'nullable|string|max:255',
            'status' => 'required|boolean',
            'categories' => 'nullable|array',
            'categories.*' => 'nullable|exists:categories,id',
            'attributes' => 'required|array|min:1',
            'attributes.*.color' => 'required|string|max:7',
            'attributes.*.colorName' => 'required|string|max:100',
            'attributes.*.images' => 'nullable|array',
            'attributes.*.sizes' => 'required|array|min:1',
            'attributes.*.sizes.*.description' => 'required|string|max:6000',
            'attributes.*.sizes.*.size' => 'required|string|max:50',
            'attributes.*.sizes.*.price' => 'required|numeric|min:0.01|max:99999.99',
            'attributes.*.sizes.*.stock' => 'required|integer|min:0|max:99999',
        ]);

        // Devolver errores de validación si hay problemas
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación en los datos del producto',
                'message' => 'Por favor, revisa los datos enviados',
                'errors' => $validator->errors()
            ], 422);
        }

        // Validación adicional: verificar que al menos un color tenga al menos una talla con stock > 0
        $hasValidStock = false;
        foreach ($attributes as $attributeIndex => $attribute) {
            if (!isset($attribute['sizes']) || !is_array($attribute['sizes'])) {
                return response()->json([
                    'error' => 'Datos de tallas inválidos',
                    'message' => "El color '{$attribute['colorName']}' no tiene tallas definidas",
                    'field' => "attributes.{$attributeIndex}.sizes"
                ], 422);
            }

            foreach ($attribute['sizes'] as $sizeIndex => $sizeData) {
                if (!isset($sizeData['stock']) || $sizeData['stock'] <= 0) {
                    continue;
                }
                $hasValidStock = true;
                break;
            }
        }

        if (!$hasValidStock) {
            return response()->json([
                'error' => 'Stock inválido',
                'message' => 'Al menos un color debe tener al menos una talla con stock mayor a 0',
                'field' => 'attributes.*.sizes.*.stock'
            ], 422);
        }

        // Obtener el usuario autenticado
        $user = Auth::user();
        $createdBy = $user ? $user->name : 'Unknown';

        // Iniciar una transacción de base de datos
        DB::beginTransaction();

        try {
            // Crear el producto
            $product = Product::create([
                'name' => $request->name,
                // 'description' => $request->description,
                'brand' => $request->brand ?: null, // Convertir string vacío a null
                'status' => $request->status,
                'created_by' => $createdBy,
            ]);

            // Asociar el producto con las categorías
            $product->categories()->attach($categories); // Insertar múltiples categorías

            // Procesar los atributos
            foreach ($attributes as $attribute) {
                Log::debug('Processing attribute:', $attribute);

                // Verificar si el atributo es un array válido
                if (!is_array($attribute)) {
                    throw new \Exception("El atributo no es un array válido.");
                }

                // Procesar las tallas
                foreach ($attribute['sizes'] as $sizeData) {
                    // Buscar la talla por description o name
                    $size = Size::where('description', $sizeData['size'])
                        ->orWhere('name', $sizeData['size'])
                        ->first();

                    if (!$size) {
                        throw new \Exception("La talla '{$sizeData['size']}' no existe en el sistema. Verifica que la talla esté registrada.");
                    }

                    // Convertir stock null a 0
                    $stock = $sizeData['stock'] ?? 0;

                    // Crear el registro en size_products
                    $sizeProduct = SizeProduct::create([
                        'product_id' => $product->id,
                        'size_id' => $size->id,
                        'description' => $sizeData['description'],
                        'color' => $attribute['color'],
                        'colorName' => $attribute['colorName'],
                        'price' => $sizeData['price'],
                        'stock' => $stock,
                    ]);

                    Log::debug('SizeProduct created:', $sizeProduct->toArray());

                    // Verificar si se creó el registro
                    if (!$sizeProduct) {
                        throw new \Exception("Error al crear la talla '{$sizeData['size']}' para el color '{$attribute['colorName']}'. Intenta nuevamente.");
                    }
                }

                // Procesar las imágenes
                if (isset($attribute['images'])) {
                    foreach ($attribute['images'] as $index => $base64Image) {
                        if (!is_string($base64Image)) {
                            throw new \Exception("La imagen para el color '{$attribute['colorName']}' no es válida. Verifica el formato de la imagen.");
                        }

                        // Validar tamaño de la imagen
                        if (!$this->validateBase64ImageSize($base64Image, 20)) {
                            throw new \Exception("La imagen excede el tamaño máximo permitido de 20MB.");
                        }

                        // Verificar si la cadena base64 incluye el prefijo
                        $imageData = $base64Image;
                        if (strpos($base64Image, 'data:image/') === false) {
                            $imageData = 'data:image/png;base64,' . $base64Image;
                        }

                        // Verificar y extraer datos base64
                        $imageParts = explode(',', $imageData);
                        if (count($imageParts) < 2) {
                            throw new \Exception("La imagen para el color '{$attribute['colorName']}' está mal formada. Verifica el formato base64.");
                        }

                        $imageData = $imageParts[1];
                        if (!$imageData) {
                            throw new \Exception("La imagen para el color '{$attribute['colorName']}' no contiene datos válidos.");
                        }

                        // Definir nombre y ruta de la imagen
                        $imageName = "{$product->id}_img" . ($index + 1) . "_" . preg_replace('/[^a-zA-Z0-9]/', '', "{$attribute['color']}") . ".png";
                        $imagePath = public_path('storage/images/products/' . $imageName);

                        // Decodificar la imagen base64 y guardar
                        file_put_contents($imagePath, base64_decode($imageData));
                    }
                }
            }

            // Confirmar la transacción
            DB::commit();

            // Llamar al método show para obtener los detalles del producto recién creado
            $productDetails = $this->show($product->id)->getOriginalContent();

            return response()->json([
                'message' => 'Producto creado satisfactoriamente',
                'product' => $productDetails,
            ], 201);
        } catch (\Exception $e) {
            // Revertir la transacción en caso de error
            DB::rollBack();
            return response()->json([
                'error' => 'An error occurred while creating the product.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @OA\Get(
     *     path="/api/products/{id}",
     *     tags={"Productos"},
     *     summary="Obtener detalles del producto",
     *     description="Recuperar los detalles de un producto basado en el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del producto a recuperar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Producto encontrado con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Producto encontrado con éxito."),
     *             @OA\Property(property="product", ref="#/components/schemas/Product")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Producto no encontrado.")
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
    public function show(string $id)
    {
        // Validate that the product exists
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['error' => 'Producto no encontrado.'], 404);
        }

        // Get categories products details
        $categoryProducts = DB::table('category_products')
            ->join('categories', 'category_products.category_id', '=', 'categories.id')
            ->where('category_products.product_id', $product->id)
            ->where('category_products.status', 1)
            ->select(
                'category_products.id as categoryProductId',
                'category_products.category_id',
                'categories.name as category',
                'category_products.created_at',
                'category_products.updated_at'
            )
            ->get();

        $categories = [];
        foreach ($categoryProducts as $categoryProduct) {
            $categories[] = [
                'categoryProductId' => $categoryProduct->categoryProductId,
                'category_id' => $categoryProduct->category_id,
                'category' => $categoryProduct->category,
                'created_at' => $categoryProduct->created_at,
                'updated_at' => $categoryProduct->updated_at,
            ];
        }

        // Get size products details
        $sizeProducts = DB::table('size_products')
            ->join('sizes', 'size_products.size_id', '=', 'sizes.id')
            ->where('size_products.product_id', $product->id)
            ->where('size_products.status', 1)
            ->select(
                'size_products.id as sizeProductId',
                'size_products.size_id',
                'sizes.description as size',
                'size_products.description',
                'size_products.price',
                'size_products.stock',
                'size_products.color',
                'size_products.colorName',
                'size_products.created_at',
                'size_products.updated_at'
            )
            ->get()
            ->groupBy('color'); // Group by color

        $attributes = [];
        foreach ($sizeProducts as $color => $sizes) {
            $sizesArray = [];
            foreach ($sizes as $size) {
                $sizesArray[] = [
                    'sizeProductId' => $size->sizeProductId,
                    'size_id' => $size->size_id,
                    'size' => $size->size,
                    'description' => $size->description,
                    'price' => $size->price,
                    'stock' => $size->stock,
                    'colorName' => $size->colorName,
                    'created_at' => $size->created_at,
                    'updated_at' => $size->updated_at,
                ];
            }

            // Generate URLs for images based on color
            $imageUrls = [];
            $imagePath = public_path('storage/images/products/');
            $files = File::files($imagePath);

            foreach ($files as $file) {
                if (preg_match('/^' . $product->id . '_img\d+_' . preg_replace('/[^a-zA-Z0-9]/', '', $color) . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                    $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                }
            }

            $attributes[] = [
                'color' => $color,
                'colorName' => $sizes->first()->colorName,
                'images' => $imageUrls,
                'sizes' => $sizesArray,
            ];
        }

        // Prepare the response data
        $response = [
            'id' => $product->id,
            'name' => $product->name,
            'brand' => $product->brand,
            'status' => $product->status,
            'created_by' => $product->created_by,
            'created_at' => $product->created_at,
            'updated_by' => $product->updated_by,
            'updated_at' => $product->updated_at,
            'categories' => $categories,
            'attributes' => $attributes,
        ];

        // Return the product details
        return response()->json($response, 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/products/{id}",
     *     tags={"Productos"},
     *     summary="Actualizar un producto existente",
     *     description="Actualiza los detalles de un producto existente basado en el ID proporcionado. Permite gestionar imágenes asociadas al producto, categorías, y atributos como tallas, colores, precios y stock.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del producto a actualizar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para actualizar el producto, incluyendo las imágenes, categorías, y atributos",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre del producto",
     *                 example="Nombre del Producto Actualizado"
     *             ),
     *             @OA\Property(
     *                 property="brand",
     *                 type="string",
     *                 description="Marca del producto",
     *                 example="Descripción de la marca Actualizada"
     *             ),
     *             @OA\Property(
     *                 property="categories",
     *                 type="array",
     *                 description="Arreglo de IDs de nuevas categorías para asociar al producto",
     *                 @OA\Items(
     *                     type="integer",
     *                     example=3
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="deactivate_categories",
     *                 type="array",
     *                 description="Arreglo de IDs de categorías a desactivar",
     *                 @OA\Items(
     *                     type="integer",
     *                     example=2
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="deleted_images",
     *                 type="array",
     *                 description="Lista de nombres de imágenes a eliminar",
     *                 @OA\Items(
     *                     type="string",
     *                     example="123_img1_FF5733.png"
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="attributes",
     *                 type="array",
     *                 description="Lista de atributos del producto con color, imágenes y tallas",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="color", type="string", example="#FF5733"),
     *                     @OA\Property(property="colorName", type="string", example="Rojo"),
     *                     @OA\Property(
     *                         property="images",
     *                         type="array",
     *                         description="Arreglo de imágenes en formato base64 para el color especificado",
     *                         @OA\Items(
     *                             type="string",
     *                             example="iVBORw0KGgoAAAANSUhEUgAA..."
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="sizes",
     *                         type="array",
     *                         description="Arreglo de las tallas",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="description", type="string", description="Descripción del producto", example="Descripción del Producto Actualizado"),
     *                             @OA\Property(property="size", type="string", example="M"),
     *                             @OA\Property(property="price", type="number", format="float", example=99.99),
     *                             @OA\Property(property="stock", type="integer", example=50)
     *                         )
     *                     )
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="deactivate_colors",
     *                 type="array",
     *                 description="Arreglo de colores a desactivar",
     *                 @OA\Items(
     *                     type="string",
     *                     example="#FF5733"
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="deactivate_size",
     *                 type="array",
     *                 description="Arreglo para desactivar tallas específicas de ciertos colores",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="color", type="string", example="#FF5733"),
     *                     @OA\Property(
     *                         property="sizes",
     *                         type="array",
     *                         description="Arreglo de las tallas a desactivar",
     *                         @OA\Items(
     *                             type="string",
     *                             example="M"
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Producto actualizado exitosamente",
     *         @OA\JsonContent(
     *            @OA\Property(
     *                 property="product",
     *                 ref="#/components/schemas/Product"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Producto no encontrado.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Error de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="An error occurred while updating the product."),
     *             @OA\Property(property="message", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function update(Request $request, string $id)
    {
        // Verificar que el producto exista
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        // Definir reglas de validación
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'categories' => 'nullable|array',
            'categories.*' => 'integer|exists:categories,id',
            'deactivate_categories' => 'nullable|array',
            'deactivate_categories.*' => 'integer|exists:categories,id',
            'attributes' => 'nullable|array',
            'attributes.*.color' => 'nullable|string|max:7',
            'attributes.*.colorName' => 'nullable|string|max:100',
            'attributes.*.sizes' => 'nullable|array',
            'attributes.*.sizes.*.description' => 'nullable|string|max:6000',
            'attributes.*.sizes.*.size' => 'nullable|string|max:50',
            'attributes.*.sizes.*.price' => 'nullable|numeric|min:0.01|max:99999.99',
            'attributes.*.sizes.*.stock' => 'nullable|integer|min:0|max:99999',
            'deleted_images' => 'nullable|array',
            'deleted_images.*' => 'nullable|string',
            'deactivate_colors' => 'nullable|array',
            'deactivate_colors.*' => 'string',
            'deactivate_size' => 'nullable|array',
            'deactivate_size.*.color' => 'required_with:deactivate_size|string',
            'deactivate_size.*.sizes' => 'required_with:deactivate_size|array',
            'deactivate_size.*.sizes.*' => 'string',
        ]);

        // Comprobar errores de validación
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación en los datos del producto',
                'message' => 'Por favor, revisa los datos enviados',
                'errors' => $validator->errors()
            ], 422);
        }

        // Validación adicional para atributos si se están enviando
        if ($request->has('attributes') && is_array($request->input('attributes'))) {
            $attributes = $request->input('attributes');
            
            // Verificar que al menos un color tenga al menos una talla con stock > 0
            $hasValidStock = false;
            foreach ($attributes as $attributeIndex => $attribute) {
                if (!isset($attribute['sizes']) || !is_array($attribute['sizes'])) {
                    return response()->json([
                        'error' => 'Datos de tallas inválidos',
                        'message' => "El color '{$attribute['colorName']}' no tiene tallas definidas",
                        'field' => "attributes.{$attributeIndex}.sizes"
                    ], 422);
                }

                foreach ($attribute['sizes'] as $sizeIndex => $sizeData) {
                    if (!isset($sizeData['stock']) || $sizeData['stock'] <= 0) {
                        continue;
                    }
                    $hasValidStock = true;
                    break;
                }
            }

            if (!$hasValidStock) {
                return response()->json([
                    'error' => 'Stock inválido',
                    'message' => 'Al menos un color debe tener al menos una talla con stock mayor a 0',
                    'field' => 'attributes.*.sizes.*.stock'
                ], 422);
            }
        }

        DB::beginTransaction();

        try {
            // Actualizar campos básicos del producto
            $data = $request->only(['name', 'brand']);
            
            // Convertir brand vacío a null
            if (isset($data['brand']) && $data['brand'] === '') {
                $data['brand'] = null;
            }
            
            $product->fill($data);
            $product->updated_by = Auth::user()->name;
            $product->updated_at = now();
            $product->save();

            // Manejar nuevas categorías
            if ($request->has('categories')) {
                foreach ($request->input('categories') as $categoryId) {
                    $existingCategory = CategoryProduct::where('product_id', $product->id)
                        ->where('category_id', $categoryId)
                        ->first();

                    // Si ya existe la categoría y está activa, enviar error
                    if ($existingCategory && $existingCategory->status == 1) {
                        return response()->json([
                            'error' => 'Categoría duplicada',
                            'message' => "La categoría con ID {$categoryId} ya está asociada al producto.",
                            'field' => 'categories'
                        ], 422);
                    }

                    // Si no existe la asociación, crear una nueva
                    if (!$existingCategory) {
                        CategoryProduct::create([
                            'product_id' => $product->id,
                            'category_id' => $categoryId,
                            'status' => 1 // Asegurarse de que la nueva categoría esté activa
                        ]);
                    } elseif ($existingCategory->status == 0) {
                        // Si la categoría está desactivada, reactivarla
                        $existingCategory->status = 1;
                        $existingCategory->save();
                    }
                }
            }

            // Manejar desactivación de categorías
            if ($request->has('deactivate_categories')) {
                foreach ($request->input('deactivate_categories') as $categoryId) {
                    $categoryProduct = CategoryProduct::where('product_id', $product->id)
                        ->where('category_id', $categoryId)
                        ->first();
                    if ($categoryProduct) {
                        $categoryProduct->status = 0;  // Cambiar columna 'status' a 0
                        $categoryProduct->save();
                    } else {
                        return response()->json([
                            'error' => 'Categoría no encontrada',
                            'message' => "La categoría con ID {$categoryId} no está asociada al producto.",
                            'field' => 'deactivate_categories'
                        ], 422);
                    }
                }
            }

            // Manejar imágenes
            if ($request->has('attributes')) {
                foreach ($request->input('attributes') as $attribute) {
                    $color = $attribute['color'];
                    $images = $attribute['images'] ?? [];

                    // Get existing images for this color
                    $existingImages = glob(public_path("storage/images/products/{$product->id}_img*_" . preg_replace('/[^a-zA-Z0-9]/', '', $color) . ".png"));

                    // Find highest number
                    $maxNumber = 0;
                    foreach ($existingImages as $image) {
                        if (preg_match("/img(\d+)_/", $image, $matches)) {
                            $maxNumber = max($maxNumber, (int) $matches[1]);
                        }
                    }

                    foreach ($images as $base64Image) {
                        if (!empty($base64Image)) {
                            // Validar tamaño de la imagen
                            if (!$this->validateBase64ImageSize($base64Image, 20)) {
                                throw new \Exception("La imagen excede el tamaño máximo permitido de 20MB.");
                            }

                            $maxNumber++;
                            $imageName = "{$product->id}_img{$maxNumber}_" . preg_replace('/[^a-zA-Z0-9]/', '', $color) . ".png";
                            $imagePath = public_path('storage/images/products/' . $imageName);
                            file_put_contents($imagePath, base64_decode($base64Image));
                        }
                    }
                }
            }


            // Manejar imágenes eliminadas
            if ($request->has('deleted_images')) {
                foreach ($request->input('deleted_images') as $image) {
                    $imagePath = public_path('storage/images/products/' . $image);

                    // Verificar si la imagen existe
                    if (file_exists($imagePath)) {
                        // Eliminar la imagen
                        unlink($imagePath);

                        // Renombrar imágenes restantes
                        $colorHex = substr($image, strrpos($image, '_') + 1, 7);
                        $remainingImages = glob(public_path("storage/images/products/{$product->id}_img*_$colorHex"));

                        foreach ($remainingImages as $key => $remainingImage) {
                            // Obtener el nuevo índice
                            $newIndex = $key + 1; // Comenzar desde 1
                            $newImageName = "{$product->id}_img{$newIndex}_{$colorHex}.png";
                            $newImagePath = public_path("storage/images/products/{$newImageName}");

                            // Renombrar la imagen
                            rename($remainingImage, $newImagePath);
                        }
                    }
                }
            }




            // Manejar nuevos colores y tamaños asociados
            if ($request->has('attributes')) {
                foreach ($request->input('attributes') as $attribute) {
                    $color = $attribute['color'];
                    $colorName = $attribute['colorName'];

                    // Verificar si existe una asociación para el color en SizeProduct
                    $sizeProducts = SizeProduct::where('product_id', $product->id)
                        ->where('color', $color)
                        ->with('size')
                        ->get();

                    foreach ($attribute['sizes'] as $sizeData) {
                        // Buscar el size_id basado en la descripción o nombre de la talla
                        $size = Size::where('description', $sizeData['size'])
                            ->orWhere('name', $sizeData['size'])
                            ->first();

                        // Si no se encuentra la talla, lanzar un error
                        if (!$size) {
                            return response()->json([
                                'error' => 'Talla no encontrada',
                                'message' => "La talla '{$sizeData['size']}' no existe en el sistema. Verifica que la talla esté registrada.",
                                'field' => 'attributes.*.sizes.*.size'
                            ], 422);
                        }

                        // Verificar si ya existe una asociación activa con el tamaño y color
                        $existingSizeProduct = $sizeProducts->firstWhere('size_id', $size->id);

                        // Convertir stock null a 0
                        $stock = $sizeData['stock'] ?? 0;
                        
                        if ($existingSizeProduct) {
                            // Si ya existe y está activa, actualizar los valores de description, price y stock
                            if ($existingSizeProduct->status == 1) {
                                $existingSizeProduct->description = $sizeData['description'];
                                $existingSizeProduct->price = $sizeData['price'];
                                $existingSizeProduct->stock = $stock;
                                $existingSizeProduct->color = $color;
                                $existingSizeProduct->colorName = $colorName;
                                $existingSizeProduct->save();
                            } else {
                                // Si está inactiva, reactivarla
                                $existingSizeProduct->status = 1;
                                $existingSizeProduct->description = $sizeData['description'];
                                $existingSizeProduct->price = $sizeData['price'];
                                $existingSizeProduct->stock = $stock;
                                $existingSizeProduct->color = $color;
                                $existingSizeProduct->colorName = $colorName;
                                $existingSizeProduct->save();
                            }
                        } else {
                            // Crear un nuevo registro si no existe
                            SizeProduct::create([
                                'product_id' => $product->id,
                                'size_id' => $size->id,
                                'description' => $sizeData['description'],
                                'color' => $color,
                                'colorName' => $colorName,
                                'price' => $sizeData['price'],
                                'stock' => $stock,
                                'status' => 1
                            ]);
                        }
                    }
                }
            }

            // Manejar desactivación de colores
            if ($request->has('deactivate_colors')) {
                foreach ($request->input('deactivate_colors') as $color) {
                    $sizeProducts = SizeProduct::where('product_id', $product->id)
                        ->where('color', $color)
                        ->get();

                                            if ($sizeProducts->isEmpty()) {
                            return response()->json([
                                'error' => 'Color no encontrado',
                                'message' => "El color '{$color}' no existe para este producto.",
                                'field' => 'deactivate_colors'
                            ], 422);
                        }

                    foreach ($sizeProducts as $sizeProduct) {
                        $sizeProduct->status = 0;  // Cambiar columna 'status' a 0
                        $sizeProduct->save();
                    }
                }
            }

            // Manejar desactivación de tallas por color
            if ($request->has('deactivate_size')) {
                foreach ($request->input('deactivate_size') as $deactivation) {
                    $color = $deactivation['color'];
                    foreach ($deactivation['sizes'] as $sizeName) {
                        // Buscar el size_id basado en la descripción o nombre de la talla
                        $size = Size::where('description', $sizeName)
                            ->orWhere('name', $sizeName)
                            ->first();

                        if (!$size) {
                            return response()->json([
                                'error' => 'Talla no encontrada',
                                'message' => "La talla '{$sizeName}' no existe en el sistema.",
                                'field' => 'deactivate_size.*.sizes'
                            ], 422);
                        }

                        $sizeProduct = SizeProduct::where('product_id', $product->id)
                            ->where('color', $color)
                            ->where('size_id', $size->id) // Cambiar 'size' a 'size_id'
                            ->first();

                        if ($sizeProduct) {
                            $sizeProduct->status = 0;  // Cambiar columna 'status' a 0
                            $sizeProduct->save();
                        } else {
                            return response()->json([
                                'error' => 'Talla no encontrada',
                                'message' => "La talla '{$sizeName}' para el color '{$color}' no existe en este producto.",
                                'field' => 'deactivate_size'
                            ], 422);
                        }
                    }
                }
            }

            DB::commit();

            // Llamar al método show para obtener los detalles del producto actualizado
            $productDetails = $this->show($product->id)->getOriginalContent();

            return response()->json([
                'message' => 'Product updated successfully',
                'product' => $productDetails,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'An error occurred while updating the product.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/products/{id}/deactivate",
     *     tags={"Productos"},
     *     summary="Desactivar un producto",
     *     description="Actualiza el estado del producto a inactivo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del producto a desactivar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Producto desactivado con éxito.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Producto desactivado con éxito.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Producto no encontrado.")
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
    public function deactivate(string $id)
    {
        // Validate that the product exists
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        // Update the product status to inactive
        $product->update([
            'status' => 0,
            'updated_by' => Auth::user()->name,
            'updated_at' => now(),
        ]);

        // Return a response confirming deactivation
        return response()->json([
            'message' => 'Product has been deactivated successfully.',
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/products/{id}/activate",
     *     tags={"Productos"},
     *     summary="Activar un producto",
     *     description="Actualiza el estado del producto a activo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del producto a activar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Producto activado exitosamente.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Producto activado exitosamente.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Producto no encontrado.")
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
    public function activate(string $id)
    {
        // Validate that the product exists
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        // Update the product status to active
        $product->update([
            'status' => 1,
            'updated_by' => Auth::user()->name,
            'updated_at' => now(),
        ]);

        // Return response confirming the activation
        return response()->json([
            'message' => 'Product has been activated successfully.',
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/public/newest-products",
     *     tags={"Productos Públicos"},
     *     summary="Obtener los 10 productos más recientes",
     *     description="Obtiene los 10 productos más recientes incluyendo sus detalles, colores, tallas e imágenes. Incluye productos recién creados y productos existentes con nuevos size_products agregados recientemente. Solo incluye tallas activas con stock disponible (> 0).",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de los 10 productos más recientes",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Camisa Casual"),
     *                 @OA\Property(property="brand", type="string", example="Nike"),
     *                 @OA\Property(property="description", type="string", example="Camisa casual de algodón"),
     *                 @OA\Property(property="color", type="string", example="000000"),
     *                 @OA\Property(property="colorName", type="string", example="Negro"),
     *                 @OA\Property(property="price", type="string", example="100.00"),
     *                 @OA\Property(
     *                     property="sizes",
     *                     type="array",
     *                     @OA\Items(
     *                         type="string",
     *                         example="M"
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="images",
     *                     type="array",
     *                     @OA\Items(
     *                         type="string",
     *                         example="http://example.com/storage/images/products/1_img1_000000.png"
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getNewestProducts()
    {
        // Obtener productos con la fecha más reciente de actualización (ya sea del producto o de sus size_products)
        $products = DB::table('products as p')
            ->select(
                'p.id',
                'p.name',
                'p.brand',
                'sp.description',
                'sp.color',
                'sp.colorName',
                'sp.price',
                DB::raw('GREATEST(p.created_at, p.updated_at, MAX(sp.created_at)) as latest_activity')
            )
            ->joinSub(
                DB::table('size_products')
                    ->select('product_id', 'description', 'color', 'colorName', 'price', 'created_at')
                    ->whereIn('id', function ($query) {
                        $query->select(DB::raw('MIN(id)'))
                            ->from('size_products')
                            ->where('status', 1)
                            ->where('stock', '>', 0)
                            ->groupBy('product_id');
                    }),
                'sp',
                function ($join) {
                    $join->on('p.id', '=', 'sp.product_id');
                }
            )
            ->where('p.status', 1)
            ->groupBy('p.id', 'p.name', 'p.brand', 'sp.description', 'sp.color', 'sp.colorName', 'sp.price', 'p.created_at', 'p.updated_at')
            ->orderBy('latest_activity', 'desc')
            ->take(10)
            ->get();

        $productsWithSizes = $products->map(function ($product) {
            $sizes = DB::table('size_products as sp')
                ->join('sizes as s', 's.id', '=', 'sp.size_id')
                ->where('sp.product_id', $product->id)
                ->where('sp.status', 1)
                ->where('sp.color', $product->color)
                ->where('sp.stock', '>', 0)
                ->select('s.description')
                ->get()
                ->pluck('description');

            $imageUrls = [];
            $imagePath = public_path('storage/images/products/');
            $files = File::files($imagePath);

            foreach ($files as $file) {
                $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $product->color);
                if (preg_match('/^' . $product->id . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                    $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                }
            }

            $promotion = DB::table('product_promotions')
                ->join('promotions', 'product_promotions.promotion_id', '=', 'promotions.id')
                ->where('product_promotions.product_id', $product->id)
                ->where('promotions.status', 1)
                ->whereDate('promotions.start_date', '<=', now())
                ->whereDate('promotions.end_date', '>=', now())
                ->select('promotions.discount', 'promotions.type')
                ->first();

            $discount = $promotion->discount ?? 0;
            $discountType = $promotion->type ?? '';

            $newPrice = $product->price;
            if ($discountType === '$') {
                $newPrice = max($product->price - $discount, 0);
            } elseif ($discountType === '%') {
                $newPrice = $product->price * (1 - $discount / 100);
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand,
                'description' => $product->description,
                'color' => $product->color,
                'colorName' => $product->colorName,
                'price' => $product->price,
                'new_price' => number_format($newPrice, 2),
                'discount' => $discount,
                'discount_type' => $discountType,
                'sizes' => $sizes,
                'images' => $imageUrls
            ];
        });

        return response()->json($productsWithSizes);
    }


    /**
     * @OA\Get(
     *     path="/api/public/trending-products",
     *     tags={"Productos Públicos"},
     *     summary="Obtener los 10 productos más vendidos",
g     *     description="Obtiene los 10 productos con más ventas incluyendo sus detalles, colores, tallas e imágenes. Solo incluye tallas activas con stock disponible (> 0).",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de productos en tendencia",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Camisa Casual"),
     *                 @OA\Property(property="brand", type="string", example="Nike"),
     *                 @OA\Property(property="description", type="string", example="Camisa casual de algodón"),
     *                 @OA\Property(property="color", type="string", example="000000"),
     *                 @OA\Property(property="colorName", type="string", example="Negro"),
     *                 @OA\Property(property="price", type="string", example="100.00"),
     *                 @OA\Property(property="total_sales", type="integer", example=150),
     *                 @OA\Property(
     *                     property="sizes",
     *                     type="array",
     *                     @OA\Items(
     *                         type="string",
     *                         example="M"
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="images",
     *                     type="array",
     *                     @OA\Items(
     *                         type="string",
     *                         example="http://example.com/storage/images/products/1_img1_000000.png"
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getTrendingProducts()
    {
        $trendingProducts = DB::table('order_products as op')
            ->select(
                'p.id',
                'p.name',
                'p.brand',
                'sp.description',
                'sp.color',
                'sp.colorName',
                'sp.price',
                DB::raw('COUNT(op.id) as total_sales')
            )
            ->join('size_products as sp', 'sp.id', '=', 'op.size_product_id')
            ->join('products as p', function ($join) {
                $join->on('p.id', '=', 'sp.product_id')
                    ->where('p.status', '=', 1);
            })
            ->where('sp.status', 1)
            ->where('sp.stock', '>', 0)
            ->groupBy('p.id', 'p.name', 'p.brand', 'sp.description', 'sp.color', 'sp.colorName', 'sp.price')
            ->orderBy('total_sales', 'desc')
            ->take(10)
            ->get();

        if ($trendingProducts->isEmpty()) {
            $trendingProducts = DB::table('size_products as sp')
                ->select(
                    'p.id',
                    'p.name',
                    'p.brand',
                    'sp.description',
                    'sp.color',
                    'sp.colorName',
                    'sp.price',
                    DB::raw('0 as total_sales')
                )
                ->join('products as p', function ($join) {
                    $join->on('p.id', '=', 'sp.product_id')
                        ->where('p.status', '=', 1);
                })
                ->where('sp.status', 1)
                ->where('sp.stock', '>', 0)
                ->inRandomOrder()
                ->take(10)
                ->get();
        }

        $productsWithDetails = $trendingProducts->map(function ($product) {
            $sizes = DB::table('size_products as sp')
                ->join('sizes as s', 's.id', '=', 'sp.size_id')
                ->where('sp.product_id', $product->id)
                ->where('sp.color', $product->color)
                ->where('sp.status', 1)
                ->where('sp.stock', '>', 0)
                ->select('s.description')
                ->get()
                ->pluck('description');

            $imageUrls = [];
            $imagePath = public_path('storage/images/products/');
            $files = File::files($imagePath);

            foreach ($files as $file) {
                $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $product->color);
                if (preg_match('/^' . $product->id . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                    $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                }
            }
            $promotion = DB::table('product_promotions')
                ->join('promotions', 'product_promotions.promotion_id', '=', 'promotions.id')
                ->where('product_promotions.product_id', $product->id)
                ->where('promotions.status', 1)
                ->whereDate('promotions.start_date', '<=', now())
                ->whereDate('promotions.end_date', '>=', now())
                ->select('promotions.discount', 'promotions.type')
                ->first();

            $discount = $promotion->discount ?? 0;
            $discountType = $promotion->type ?? '';

            $newPrice = $product->price;
            if ($discountType === '$') {
                $newPrice = max($product->price - $discount, 0);
            } elseif ($discountType === '%') {
                $newPrice = $product->price * (1 - $discount / 100);
            }
            return [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand,
                'description' => $product->description,
                'color' => $product->color,
                'colorName' => $product->colorName,
                'price' => $product->price,
                'new_price' => number_format($newPrice, 2),
                'discount' => $discount,
                'discount_type' => $discountType,
                'total_sales' => $product->total_sales,
                'sizes' => $sizes,
                'images' => $imageUrls
            ];
        });

        return response()->json($productsWithDetails);
    }

    /**
     * @OA\Get(
     *     path="/api/public/products/{id}",
     *     tags={"Productos Públicos"},
     *     summary="Obtener detalles completos de un producto",
     *     description="Obtiene toda la información de un producto incluyendo colores, tallas, stock y precios. Solo incluye colores que tienen tallas con stock disponible (> 0).",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del producto",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Detalles del producto",
     *         @OA\JsonContent(
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="brand", type="string"),
     *             @OA\Property(
     *                 property="colors",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="color", type="string"),
     *                     @OA\Property(property="colorName", type="string"),
     *                     @OA\Property(property="description", type="string"),
     *                     @OA\Property(
     *                         property="sizes",
     *                         type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="size_id", type="integer"),
     *                             @OA\Property(property="name", type="string"),
     *                             @OA\Property(property="stock", type="integer"),
     *                             @OA\Property(property="price", type="number")
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="images",
     *                         type="array",
     *                         @OA\Items(type="string")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Producto no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Producto no encontrado")
     *         )
     *     )
     * )
     */
   public function getProductDetails($id)
{
    $product = DB::table('products')
        ->where('id', $id)
        ->where('status', 1)
        ->first();

    if (!$product) {
        return response()->json(['error' => 'Producto no encontrado'], 404);
    }

    $categories = DB::table('categories')
        ->join('category_products', 'categories.id', '=', 'category_products.category_id')
        ->where('category_products.product_id', $id)
        ->select('categories.id', 'categories.name')
        ->get();

    // Obtener colores únicos que tienen tallas con stock disponible
    $colors = DB::table('size_products')
        ->where('product_id', $id)
        ->where('status', 1)
        ->where('stock', '>', 0)
        ->select('color', 'colorName', 'description')
        ->groupBy('color', 'colorName', 'description')
        ->get();

    // Traer promociones activas UNA VEZ para el producto
    $promotion = DB::table('product_promotions')
        ->join('promotions', 'product_promotions.promotion_id', '=', 'promotions.id')
        ->where('product_promotions.product_id', $id)
        ->where('promotions.status', 1)
        ->whereDate('promotions.start_date', '<=', now())
        ->whereDate('promotions.end_date', '>=', now())
        ->select('promotions.discount', 'promotions.type')
        ->first();

    $discount = $promotion->discount ?? 0;
    $discountType = $promotion->type ?? '';

    $productDetails = [
        'id' => $product->id,
        'name' => $product->name,
        'brand' => $product->brand,
        'categories' => $categories,
        'colors' => $colors->map(function ($color) use ($id, $discount, $discountType) {
            // Obtener el ID del primer size_product de este color
            $firstSizeProduct = DB::table('size_products')
                ->where('product_id', $id)
                ->where('color', $color->color)
                ->where('status', 1)
                ->orderBy('id')
                ->first();

            // Obtener las tallas para este color específico
            $sizes = DB::table('size_products as sp')
                ->join('sizes as s', 's.id', '=', 'sp.size_id')
                ->where('sp.product_id', $id)
                ->where('sp.color', $color->color)
                ->where('sp.status', 1)
                ->where('sp.stock', '>', 0)
                ->select(
                    'sp.id',
                    'sp.size_id', 
                    's.description',
                    'sp.stock',
                    'sp.price'
                )
                ->get()
                ->map(function ($size) use ($discount, $discountType) {
                    $newPrice = $size->price;

                    if ($discountType === '$') {
                        $newPrice = max($size->price - $discount, 0);
                    } elseif ($discountType === '%') {
                        $newPrice = $size->price * (1 - $discount / 100);
                    }

                    return [
                        'id' => $size->id,
                        'size_id' => $size->size_id,
                        'name' => $size->description,
                        'stock' => $size->stock,
                        'price' => $size->price,
                        'new_price' => round($newPrice, 2),
                        'discount' => $discount,
                        'discount_type' => $discountType
                    ];
                });

            // Obtener imágenes para este color
            $imageUrls = [];
            $imagePath = public_path('storage/images/products/');
            
            if (is_dir($imagePath)) {
                $files = File::files($imagePath);
                foreach ($files as $file) {
                    $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $color->color);
                    if (preg_match('/^' . $id . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                        $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                    }
                }
            }

            return [
                'color' => $color->color,
                'colorName' => $color->colorName,
                'description' => $color->description,
                'sizes' => $sizes,
                'images' => $imageUrls
            ];
        })
    ];

    return response()->json($productDetails);
}


    /**
     * @OA\Get(
     *     path="/api/public/products",
     *     summary="Obtener productos con descuentos aplicados",
     *     description="Esta API obtiene una lista de productos con información de descuentos aplicados si tienen una promoción activa. Solo incluye productos que tienen al menos una talla con stock disponible (> 0). Si no tienen promoción, el descuento será 0 y el tipo de descuento será vacío.",
     *     operationId="getProductsDiscount",
     *     tags={"Productos Públicos"},
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         required=false,
     *         description="Filtrar productos por nombre (búsqueda parcial)",
     *         @OA\Schema(type="string"),
     *     ),
     *     @OA\Parameter(
     *         name="brand",
     *         in="query",
     *         required=false,
     *         description="Filtrar productos por marca (búsqueda parcial)",
     *         @OA\Schema(type="string"),
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         required=false,
     *         description="Filtrar productos por estado (1=activo, 0=inactivo)",
     *         @OA\Schema(type="boolean"),
     *     ),
     *     @OA\Parameter(
     *         name="created_from",
     *         in="query",
     *         required=false,
     *         description="Fecha de creación inicial (formato YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date"),
     *     ),
     *     @OA\Parameter(
     *         name="created_to",
     *         in="query",
     *         required=false,
     *         description="Fecha de creación final (formato YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date"),
     *     ),
     * @OA\Parameter(
     *     name="sort_by",
     *     in="query",
     *     required=false,
     *     description="Campo por el que ordenar los productos (status, category, created_at, stock, name, brand, price). Por defecto: created_at",
     *     @OA\Schema(type="string", enum={"status", "category", "created_at", "stock", "name", "brand", "price"}),
     * ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         required=false,
     *         description="Orden de los resultados (asc o desc). Por defecto: desc (más nuevo primero)",
     *         @OA\Schema(type="string", enum={"asc", "desc"}),
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="Número de productos por página (paginación)",
     *         @OA\Schema(type="integer", default=10),
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="Número de la página para la paginación",
     *         @OA\Schema(type="integer", default=1),
     *     ),
     *     @OA\Parameter(
     *         name="categories",
     *         in="query",
     *         required=false,
     *         description="IDs de categorías para filtrar productos (separados por comas)",
     *         @OA\Schema(type="string", example="1,2,3"),
     *     ),
     *     @OA\Parameter(
     *         name="sizes",
     *         in="query",
     *         required=false,
     *         description="IDs de tallas para filtrar productos (separados por comas)",
     *         @OA\Schema(type="string", example="1,2,3"),
     *     ),
     * @OA\Parameter(
     *     name="min_price",
     *     in="query",
     *     required=false,
     *     description="Precio mínimo para filtrar productos",
     *     @OA\Schema(type="number", format="float", example=10.00),
     * ),
     * @OA\Parameter(
     *     name="max_price",
     *     in="query",
     *     required=false,
     *     description="Precio máximo para filtrar productos",
     *     @OA\Schema(type="number", format="float", example=100.00),
     * ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de productos con descuentos aplicados",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="current_page", type="integer", description="Número de la página actual"),
     *             @OA\Property(property="total_pages", type="integer", description="Número total de páginas"),
     *             @OA\Property(property="total_items", type="integer", description="Número total de productos"),
     *             @OA\Property(
     *                 property="products",
     *                 type="array",
     *                 description="Lista de productos",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", description="ID del producto"),
     *                     @OA\Property(property="name", type="string", description="Nombre del producto"),
     *                     @OA\Property(property="brand", type="string", description="Marca del producto"),
     *                     @OA\Property(property="status", type="boolean", description="Estado del producto (activo/inactivo)"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", description="Fecha de creación"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", description="Fecha de actualización"),
     *                     @OA\Property(property="total_stock", type="integer", description="Stock total del producto"),
     *                     @OA\Property(property="discount", type="number", format="float", description="Descuento aplicado"),
     *                     @OA\Property(property="discount_type", type="string", description="Tipo de descuento ('$' para monto fijo, '%' para porcentaje)"),
     *                     @OA\Property(
     *                         property="attributes",
     *                         type="array",
     *                         description="Atributos del producto agrupados por color",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="color", type="string", description="Código del color"),
     *                             @OA\Property(property="colorName", type="string", description="Nombre del color"),
     *                             @OA\Property(
     *                                 property="sizes",
     *                                 type="array",
     *                                 description="Tamaños disponibles para el color",
     *                                 @OA\Items(
     *                                     type="object",
     *                                     @OA\Property(property="size", type="string", description="Tamaño"),
     *                                     @OA\Property(property="price", type="number", format="float", description="Precio original"),
     *                                     @OA\Property(property="new_price", type="number", format="float", description="Precio con descuento aplicado"),
     *                                     @OA\Property(property="stock", type="integer", description="Stock disponible para el tamaño"),
     *                                     @OA\Property(property="created_at", type="string", format="date-time", description="Fecha de creación del tamaño"),
     *                                     @OA\Property(property="updated_at", type="string", format="date-time", description="Fecha de actualización del tamaño")
     *                                 )
     *                             )
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Petición inválida",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", description="Descripción del error")
     *         )
     *     )
     * )
     */
    public function getProducts(Request $request)
    {
        $allowedSortFields = ['status', 'category', 'created_at', 'stock', 'name', 'brand', 'price'];


        $request->validate([
            'created_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:created_to'],
            'created_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:created_from'],
            'sort_by' => ['nullable', 'in:' . implode(',', $allowedSortFields)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1'],
            'categories' => ['nullable', 'string', 'regex:/^[0-9,]+$/'],
            'sizes' => ['nullable', 'string', 'regex:/^[0-9,]+$/'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],

        ]);

        $query = DB::table('products')
            ->select(
                'products.id',
                'products.name',
                'products.brand',
                'products.status',
                'products.created_at',
                'products.updated_at',
                DB::raw('SUM(size_products.stock) as total_stock')
            )
            ->leftJoin('size_products', function ($join) {
                $join->on('products.id', '=', 'size_products.product_id')
                    ->where('size_products.status', '=', 1)
                    ->where('size_products.stock', '>', 0);
            })
            ->leftJoin('category_products', 'products.id', '=', 'category_products.product_id')
            ->where('products.status', '=', 1)
            ->groupBy('products.id', 'products.name', 'products.brand', 'products.status', 'products.created_at', 'products.updated_at')
            ->having('total_stock', '>', 0);

        if ($request->filled('categories')) {
            $categoryIds = explode(',', $request->input('categories'));

            // For each category ID, we need to ensure the product is associated with it
            foreach ($categoryIds as $categoryId) {
                $query->whereExists(function ($query) use ($categoryId) {
                    $query->select(DB::raw(1))
                        ->from('category_products')
                        ->whereRaw('category_products.product_id = products.id')
                        ->where('category_products.category_id', $categoryId)
                        ->where('category_products.status', 1);
                });
            }
        }


        if ($request->filled('sizes')) {
            $sizeIds = explode(',', $request->input('sizes'));
            $query->whereExists(function ($query) use ($sizeIds) {
                $query->select(DB::raw(1))
                    ->from('size_products')
                    ->whereRaw('size_products.product_id = products.id')
                    ->whereIn('size_products.size_id', $sizeIds)
                    ->where('size_products.status', 1)
                    ->where('size_products.stock', '>', 0);
            });
        }
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $minPrice = $request->input('min_price', 0);
            $maxPrice = $request->input('max_price', PHP_INT_MAX);

            $query->whereExists(function ($query) use ($minPrice, $maxPrice) {
                $query->select(DB::raw(1))
                    ->from('size_products as sp_price')
                    ->whereRaw('sp_price.product_id = products.id')
                    ->where('sp_price.status', 1)
                    ->where('sp_price.stock', '>', 0)
                    ->where('sp_price.price', '>=', $minPrice)
                    ->where('sp_price.price', '<=', $maxPrice)
                    ->whereRaw('sp_price.id = (SELECT MIN(id) FROM size_products WHERE product_id = sp_price.product_id AND status = 1 AND stock > 0)');
            });
        }



        if ($request->filled('name')) {
            $query->where('products.name', 'like', '%' . $request->input('name') . '%');
        }

        if ($request->filled('brand')) {
            $query->where('products.brand', 'like', '%' . $request->input('brand') . '%');
        }

        if ($request->filled('status')) {
            $query->where('products.status', $request->boolean('status') ? 1 : 0);
        }

        if ($request->filled('created_from')) {
            $query->whereDate('products.created_at', '>=', $request->input('created_from'));
        }

        if ($request->filled('created_to')) {
            $query->whereDate('products.created_at', '<=', $request->input('created_to'));
        }

        // Ordenar
        $sortBy = $request->input('sort_by', 'products.created_at');
        $order = $request->input('order', 'desc');

        if ($sortBy === 'price') {
            $query->leftJoin('size_products as sp_price', function ($join) {
                $join->on('products.id', '=', 'sp_price.product_id')
                    ->where('sp_price.status', '=', 1)
                    ->whereRaw('sp_price.id = (SELECT id FROM size_products WHERE product_id = products.id AND status = 1 ORDER BY id ASC LIMIT 1)');
            })
                ->orderBy('sp_price.price', $order);
        } else {
            $query->orderBy($sortBy === 'stock' ? 'total_stock' : $sortBy, $order);
        }

        // Paginación
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $products = $query->paginate($perPage, ['*'], 'page', $page);

        // Si no se encuentran productos válidos
        if ($products->isEmpty()) {
            return response()->json([
                'message' => 'No hay productos disponibles que cumplan con los criterios especificados.',
                'products' => [],
            ], 200);
        }

        // Procesar datos de productos
        $productsData = $products->items();
        foreach ($productsData as &$product) {
            // Obtener promociones activas para el producto
            $promotion = DB::table('product_promotions')
                ->join('promotions', 'product_promotions.promotion_id', '=', 'promotions.id')
                ->where('product_promotions.product_id', $product->id)
                ->where('promotions.status', 1)
                ->whereDate('promotions.start_date', '<=', now())
                ->whereDate('promotions.end_date', '>=', now())
                ->select('promotions.discount', 'promotions.type')
                ->first();

            // Asignar el descuento y tipo de descuento
            $product->discount = $promotion->discount ?? 0;
            $product->discount_type = $promotion->type ?? '';

            // Atributos por color
            $sizeProducts = DB::table('size_products')
                ->join('sizes', 'size_products.size_id', '=', 'sizes.id')
                ->where('size_products.product_id', $product->id)
                ->where('size_products.status', '=', 1)
                ->where('size_products.stock', '>', 0)
                ->select(
                    'size_products.color',
                    'size_products.colorName',
                    'sizes.description as size',
                    'size_products.price',
                    'size_products.stock',
                    'size_products.created_at',
                    'size_products.updated_at'
                )
                ->get()
                ->groupBy('color');

            $attributes = [];
            foreach ($sizeProducts as $color => $sizes) {
                // Solo incluir colores que tengan al menos una talla con stock
                $availableSizes = $sizes->filter(function ($size) {
                    return $size->stock > 0;
                });
                
                if ($availableSizes->isEmpty()) {
                    continue; // Saltar este color si no tiene tallas disponibles
                }
                
                $sizesArray = [];
                foreach ($availableSizes as $size) {
                    // Aplicar descuento a cada tamaño
                    $newPrice = $size->price;
                    if ($product->discount_type === '$') {
                        $newPrice = max($size->price - $product->discount, 0);
                    } elseif ($product->discount_type === '%') {
                        $newPrice = $size->price * (1 - $product->discount / 100);
                    }

                    $sizesArray[] = [
                        'size' => $size->size,
                        'price' => $size->price,
                        'new_price' => number_format($newPrice, 2),
                        'stock' => $size->stock,
                        'created_at' => $size->created_at,
                        'updated_at' => $size->updated_at,
                    ];
                }

                $imageUrls = [];
                $imagePath = public_path('storage/images/products/');
                $files = File::files($imagePath);

                foreach ($files as $file) {
                    $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $color);
                    if (preg_match('/^' . $product->id . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                        $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                    }
                }

                $attributes[] = [
                    'color' => $color,
                    'colorName' => $sizes->first()->colorName,
                    'images' => $imageUrls,
                    'sizes' => $sizesArray,
                ];
            }

            $product->attributes = $attributes;
        }

        // Responder con la información consolidada
        return response()->json([
            'current_page' => $products->currentPage(),
            'total_pages' => $products->lastPage(),
            'total_items' => $products->total(),
            'products' => $productsData,
        ]);
    }

    protected function calculateDiscount($productId, $price)
    {
        $promotion = DB::table('product_promotions')
            ->join('promotions', 'product_promotions.promotion_id', '=', 'promotions.id')
            ->where('product_promotions.product_id', $productId)
            ->where('promotions.status', 1)
            ->whereDate('promotions.start_date', '<=', now())
            ->whereDate('promotions.end_date', '>=', now())
            ->select('promotions.discount', 'promotions.type')
            ->first();

        if (!$promotion) {
            return $price; // Sin descuento
        }

        if ($promotion->type === '$') {
            return max($price - $promotion->discount, 0); // Descuento fijo
        } elseif ($promotion->type === '%') {
            return $price * (1 - $promotion->discount / 100); // Descuento porcentual
        }

        return $price; // Precio original en caso de error
    }

    /**
     * @OA\Get(
     *     path="/api/public/products/related",
     *     summary="Obtener productos relacionados por categorías",
     *     description="Retorna productos relacionados basados en categorías específicas. Solo incluye tallas con stock disponible (> 0).",
     *     tags={"Productos Públicos"},
     *     @OA\Parameter(
     *         name="categories",
     *         in="query",
     *         description="IDs de categorías separados por coma",
     *         required=true,
     *         @OA\Schema(type="string", example="1,2,3")
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Cantidad máxima de productos a retornar",
     *         required=false,
     *         @OA\Schema(type="integer", example=4)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de productos relacionados",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="products",
     *                 type="array",
     *                 description="Lista de productos",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", description="ID del producto"),
     *                     @OA\Property(property="name", type="string", description="Nombre del producto"),
     *                     @OA\Property(property="brand", type="string", description="Marca del producto"),
     *                     @OA\Property(property="status", type="boolean", description="Estado del producto (activo/inactivo)"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", description="Fecha de creación"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", description="Fecha de actualización"),
     *                     @OA\Property(property="total_stock", type="integer", description="Stock total del producto"),
     *                     @OA\Property(property="discount", type="number", format="float", description="Descuento aplicado"),
     *                     @OA\Property(property="discount_type", type="string", description="Tipo de descuento ('$' para monto fijo, '%' para porcentaje)"),
     *                     @OA\Property(
     *                         property="attributes",
     *                         type="array",
     *                         description="Atributos del producto agrupados por color",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="color", type="string", description="Código del color"),
     *                             @OA\Property(property="colorName", type="string", description="Nombre del color"),
     *                             @OA\Property(
     *                                 property="sizes",
     *                                 type="array",
     *                                 description="Tallas disponibles para este color",
     *                                 @OA\Items(
     *                                     type="object",
     *                                     @OA\Property(property="size", type="string", description="Código de la talla"),
     *                                     @OA\Property(property="description", type="string", description="Descripción de la talla"),
     *                                     @OA\Property(property="price", type="number", format="float", description="Precio de esta talla"),
     *                                     @OA\Property(property="stock", type="integer", description="Stock disponible para esta talla")
     *                                 )
     *                             ),
     *                             @OA\Property(
     *                                 property="images",
     *                                 type="array",
     *                                 description="Imágenes para este color",
     *                                 @OA\Items(
     *                                     type="string",
     *                                     description="URL de la imagen"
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
     *         description="No se encontraron productos relacionados",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="No se encontraron productos relacionados.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Error de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function getRelatedProducts(Request $request)
    {
        // Validar los parámetros de entrada
        $validator = Validator::make($request->all(), [
            'categories' => 'required|string',
            'limit' => 'nullable|integer|min:1'
        ]);

        // Devolver errores de validación si hay problemas
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Obtener y procesar las categorías
        $categoryIdsString = $request->categories;
        $categoryIds = explode(',', $categoryIdsString);

        // Definir límite (por defecto 4 si no se especifica)
        $limit = $request->limit ?? 4;

        // Construir la consulta para obtener productos relacionados
        $query = DB::table('products')
            ->select(
                'products.id',
                'products.name',
                'products.brand',
                'products.status',
                'products.created_at',
                'products.updated_at'
            )
            ->join('category_products', 'products.id', '=', 'category_products.product_id')
            ->join('size_products', function ($join) {
                $join->on('products.id', '=', 'size_products.product_id')
                    ->where('size_products.status', '=', 1)
                    ->where('size_products.stock', '>', 0);
            })
            ->where('products.status', '=', 1)
            ->whereIn('category_products.category_id', $categoryIds)
            ->groupBy('products.id', 'products.name', 'products.brand', 'products.status', 'products.created_at', 'products.updated_at')
            ->limit($limit);

        // Obtener los productos
        $products = $query->distinct()->get();

        // Si no se encuentran productos, devolver un mensaje
        if ($products->isEmpty()) {
            return response()->json(['message' => 'No se encontraron productos relacionados.'], 404);
        }

        // Procesar datos de productos
        $productsData = $products->map(function ($product) {
            // Obtener atributos y demás información 
            $sizeProducts = DB::table('size_products')
                ->join('sizes', 'size_products.size_id', '=', 'sizes.id')
                ->where('size_products.product_id', $product->id)
                ->where('size_products.status', 1)
                ->where('size_products.stock', '>', 0)
                ->select(
                    'size_products.color',
                    'size_products.colorName',
                    'size_products.description',
                    'sizes.description as size',
                    'size_products.price',
                    'size_products.stock',
                    'size_products.created_at',
                    'size_products.updated_at'
                )
                ->get();

            // Calcular stock total
            $totalStock = $sizeProducts->sum('stock');

            // Verificar si el producto tiene promoción activa
            $promotion = DB::table('product_promotions')
                ->join('promotions', 'product_promotions.promotion_id', '=', 'promotions.id')
                ->where('product_promotions.product_id', $product->id)
                ->where('promotions.status', 1)
                ->whereDate('promotions.start_date', '<=', now())
                ->whereDate('promotions.end_date', '>=', now())
                ->select('promotions.discount', 'promotions.type as discount_type')
                ->first();

            // Calcular el nuevo precio con descuento si aplica
            $discount = $promotion->discount ?? 0;
            $discountType = $promotion->discount_type ?? '';

            // Agrupar tallas por color
            $attributes = [];
            $colors = $sizeProducts->pluck('color')->unique();

            foreach ($colors as $color) {
                $sizesForColor = $sizeProducts->where('color', $color);
                $sizesArray = [];

                foreach ($sizesForColor as $size) {
                    $price = (float) $size->price;
                    $newPrice = $price;

                    if ($discountType === '$') {
                        $newPrice = max($price - $discount, 0);
                    } elseif ($discountType === '%') {
                        $newPrice = $price * (1 - $discount / 100);
                    }

                    $sizesArray[] = [
                        'size' => $size->size,
                        'description' => $size->description,
                        'price' => $price,
                        'new_price' => round($newPrice, 2),
                        'stock' => $size->stock,
                        'created_at' => $size->created_at,
                        'updated_at' => $size->updated_at
                    ];
                }

                // Obtener imágenes usando el método de getProducts
                $imageUrls = [];
                $imagePath = public_path('storage/images/products/');
                $files = File::files($imagePath);

                foreach ($files as $file) {
                    $sanitizedColor = preg_replace('/[^a-zA-Z0-9]/', '', $color);
                    if (preg_match('/^' . $product->id . '_img\d+_' . $sanitizedColor . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                        $imageUrls[] = url('storage/images/products/' . $file->getFilename());
                    }
                }

                $attributes[] = [
                    'color' => $color,
                    'colorName' => $sizesForColor->first()->colorName,
                    'images' => $imageUrls,
                    'sizes' => $sizesArray,
                ];
            }


            // Retornar datos del producto
            return [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand,
                'status' => (bool) $product->status,
                'created_at' => $product->created_at,
                'updated_at' => $product->updated_at,
                'total_stock' => $totalStock,
                'discount' => $discount ? (float) $discount : 0,
                'discount_type' => $discountType,
                'attributes' => $attributes
            ];
        });

        // Retornar productos relacionados
        return response()->json([
            'products' => $productsData
        ]);
    }
}
