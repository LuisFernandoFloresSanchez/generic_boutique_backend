<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PromotionController extends Controller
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
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *     path="/api/promotions",
     *     tags={"Promociones"},
     *     summary="Lista todos las promociones con capacidades de filtrado y ordenamiento",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filtrar promociones por nombre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="description",
     *         in="query",
     *         description="Filtrar promociones por descripción",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrar promociones por estado (true para activo [1], false para inactivo [0])",
     *         required=false,
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Parameter(
     *         name="created_from",
     *         in="query",
     *         description="Filtrar promociones creados desde esta fecha (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="created_to",
     *         in="query",
     *         description="Filtrar promociones creados hasta esta fecha (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     * @OA\Parameter(
     *     name="sort_by",
     *     in="query",
     *     description="Criterios de ordenamiento (status, category, created_at, name, start_date, end_date)",
     *     required=false,
     *     @OA\Schema(type="string")
     * ),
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
     *         description="Número de productos por página",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de promociones",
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
     *                 example=5
     *             ),
     *             @OA\Property(
     *                 property="total_items",
     *                 type="integer",
     *                 example=50
     *             ),
     *             @OA\Property(
     *                 property="promotions",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Promotion")
     *             )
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
        $allowedSortFields = ['status', 'created_at', 'description', 'name', 'start_date', 'end_date'];


        // Validate dates with specific format
        $request->validate([
            'created_from' => [
                'nullable',
                'date_format:Y-m-d', // Ensures the format is YYYY-MM-DD
                'before_or_equal:created_to', // Ensures that created_from is before or equal to created_to
            ],
            'created_to' => [
                'nullable',
                'date_format:Y-m-d', // Ensures the format is YYYY-MM-DD
                'after_or_equal:created_from', // Ensures that created_to is after or equal to created_from
            ],
            'sort_by' => [
                'nullable',
                'in:' . implode(',', $allowedSortFields), // Verifies that sort_by is in the allowed fields
            ],
        ]);

        $query = Promotion::query();

        // Apply filters
        if ($request->has('name')) {
            $query->where('name', 'like', '%' . $request->input('name') . '%');
        }

        if ($request->has('description')) {
            $query->where('description', 'like', '%' . $request->input('description') . '%');
        }

        if ($request->has('status')) {
            // Convert the status value to an integer
            $status = $request->input('status');
            $statusValue = ($status === 'true') ? 1 : ($status === 'false' ? 0 : null);

            if ($statusValue !== null) {
                $query->where('status', $statusValue);
            }
        }

        // Filter by creation date
        if ($request->has('created_from')) {
            $createdFrom = $request->input('created_from');
            $query->whereDate('created_at', '>=', $createdFrom);
        }

        if ($request->has('created_to')) {
            $createdTo = $request->input('created_to');
            $query->whereDate('created_at', '<=', $createdTo);
        }

        // Validate and apply sorting
        $sortBy = $request->input('sort_by', 'id');
        $order = $request->input('order', 'asc');

        // Sort the results
        $validSortBy = ['status', 'created_at', 'description', 'name', 'start_date', 'end_date'];
        if (!in_array($sortBy, $validSortBy)) {
            $sortBy = 'id'; // Valor por defecto
        }

        $validOrder = ['asc', 'desc'];
        if (!in_array($order, $validOrder)) {
            $order = 'asc'; // Valor por defecto
        }

        $query->orderBy($sortBy, $order);

        // Get pagination parameters
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 10);

        // Pagination
        $promotions = $query->paginate($perPage, ['*'], 'page', $page);

        // Prepare the response data
        $promotionsData = $promotions->items();


        // Return the paginated result
        return response()->json([
            'current_page' => $promotions->currentPage(),
            'total_pages' => $promotions->lastPage(),
            'total_items' => $promotions->total(),
            'promotions' => $promotionsData,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    /**
     * @OA\Post(
     *     path="/api/promotions",
     *     summary="Crear una nueva promoción",
     *     description="Crea una nueva promoción.",
     *     tags={"Promociones"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para crear la promoción.",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre de la promoción",
     *                 example="Nombre de la promción creada"
     *             ),
     *             @OA\Property(
     *                 property="type",
     *                 type="string",
     *                 description="Tipo de promoción",
     *                 example="$ o %"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 description="Descripción de la promoción",
     *                 example="Descripción de la promoció creada"
     *             ),
     *             @OA\Property(
     *                 property="start_date",
     *                 type="string",
     *                 description="fecha de inicio de la promoción",
     *                 format="date-time",
     *                 example="2024-01-24 15:30:00"
     *             ),
     *             @OA\Property(
     *                 property="end_date",
     *                 type="string",
     *                 description="fecha de termino de la promoción",
     *                 format="date-time",
     *                 example="2024-01-25 15:30:00"
     *             ),
     *             @OA\Property(
     *                 property="discount",
     *                 type="decimal",
     *                 description="descuento de la promoción con decimales",
     *                 example="99.99"
     *             ),
     *             @OA\Property(
     *                 property="images",
     *                 type="array",
     *                 description="Arreglo de imágenes en formato base64 para agregar a la promoción",
     *                 @OA\Items(
     *                     type="string",
     *                     format="byte",
     *                     example="iVBORw0KGgoAAAANSUhEUgAA..."
     *                 )
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Promoción creada con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Promoción creada con éxito"),
     *             @OA\Property(property="promotion", ref="#/components/schemas/Promotion")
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
        $images = $request->input('images');

        // Validate entry data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:promotions,name',
            'type' => 'required|string|in:$,%',
            'description' => 'required|string',
            'start_date' => 'required|date_format:Y-m-d H:i:s|before_or_equal:end_date',
            'end_date' => 'required|date_format:Y-m-d H:i:s|after_or_equal:start_date',
            'images' => 'required|array'
        ])
            ->sometimes('discount', 'required|numeric|min:0.0', function ($input) {
                return $input->type === '$';
            })
            ->sometimes('discount', 'required|numeric|min:0.0|max:100.0', function ($input) {
                return $input->type === '%';
            });

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();
        $createdBy = $user ? $user->name : 'Unknown';

        DB::beginTransaction();

        try {
            $promotion = Promotion::create([
                'name' => $request->name,
                'type' => $request->type,
                'description' => $request->description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'discount' => $request->discount,
                'created_by' => $createdBy,
            ]);

            $imageUrls = [];

            foreach ($images as $index => $base64Image) {
                if (!is_string($base64Image)) {
                    throw new \Exception("La imagen en base64 no es una cadena válida.");
                }

                // Validar tamaño de la imagen
                if (!$this->validateBase64ImageSize($base64Image, 20)) {
                    throw new \Exception("La imagen excede el tamaño máximo permitido de 20MB.");
                }

                $imageData = $base64Image;
                if (strpos($base64Image, 'data:image/') === false) {
                    $imageData = 'data:image/png;base64,' . $base64Image;
                }

                $imageParts = explode(',', $imageData);
                if (count($imageParts) < 2) {
                    throw new \Exception("La imagen base64 está mal formada.");
                }

                $imageData = $imageParts[1];
                if (!$imageData) {
                    throw new \Exception("La imagen base64 no tiene datos.");
                }

                $imageName = "{$promotion->id}_img" . ($index + 1) . ".png";
                $imagePath = public_path('storage/images/promotions/' . $imageName);

                file_put_contents($imagePath, base64_decode($imageData));

                $publicImageUrl = env('APP_URL_LOCAL') . '/storage/images/promotions/' . $imageName;
                $imageUrls[] = $publicImageUrl;
            }

            DB::commit();

            return response()->json([
                'message' => 'Promoción creada satisfactoriamente',
                'promotion' => [
                    'id' => $promotion->id,
                    'name' => $promotion->name,
                    'type' => $promotion->type,
                    'description' => $promotion->description,
                    'start_date' => $promotion->start_date,
                    'end_date' => $promotion->end_date,
                    'discount' => $promotion->discount,
                    'status' => 1,
                    'created_by' => $promotion->created_by,
                    'updated_by' => $promotion->updated_by,
                    'created_at' => $promotion->created_at,
                    'updated_at' => $promotion->updated_at,
                    'images' => $imageUrls
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'An error occurred while creating the promotion.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * @OA\Get(
     *     path="/api/promotions/{id}",
     *     tags={"Promociones"},
     *     summary="Obtener detalles de la promocion",
     *     description="Recuperar los detalles de una promoción incluyendo sus productos y categorías asociadas",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la promoción a recuperar",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Detalles de la promoción recuperada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="type", type="string"),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="start_date", type="string", format="date"),
     *             @OA\Property(property="end_date", type="string", format="date"),
     *             @OA\Property(property="discount", type="number"),
     *             @OA\Property(property="status", type="boolean"),
     *             @OA\Property(property="created_by", type="string"),
     *             @OA\Property(property="updated_by", type="string"),
     *             @OA\Property(property="created_at", type="string", format="date-time"),
     *             @OA\Property(property="updated_at", type="string", format="date-time"),
     *               @OA\Property(
     *                 property="images",
     *                 type="array",
     *                 @OA\Items(type="string"),
     *                 description="URLs de las imágenes de la promoción"
     *             ),
     *             @OA\Property(
     *                 property="categories",
     *                 type="array",
     *                 description="Categorías donde todos sus productos están en la promoción",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="name", type="string")
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="products",
     *                 type="array",
     *                 description="Productos individuales en la promoción",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="name", type="string")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Promoción no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Promoción no encontrada.")
     *         )
     *     )
     * )
     */
    public function show(string $id)
    {
        $promotion = Promotion::find($id);
        if (!$promotion) {
            return response()->json(['error' => 'Promoción no encontrada.'], 404);
        }
        // Get promotion images
        $imageUrls = [];
        $imagePath = public_path('storage/images/promotions/');
        $files = File::files($imagePath);

        foreach ($files as $file) {
            if (preg_match('/^' . $promotion->id . '_img\d+\.(png|jpg|jpeg)$/', $file->getFilename())) {
                $imageUrls[] = url('storage/images/promotions/' . $file->getFilename());
            }
        }
        // Get all products in this promotion with their status
        $productPromotions = DB::table('product_promotions as pp')
            ->where('pp.promotion_id', $id)
            ->where('pp.status', 1)
            ->join('products as p', 'pp.product_id', '=', 'p.id')
            ->where('p.status', 1)
            ->select('p.id', 'p.name')
            ->get();

        // Initialize arrays
        $categories = [];
        $products = $productPromotions->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name
            ];
        })->toArray();
        $product_ids = $productPromotions->pluck('id')->toArray();

        // Get all categories and their total products count
        $categoryTotals = DB::table('category_products')
            ->where('status', 1)
            ->groupBy('category_id')
            ->select('category_id', DB::raw('count(*) as total'))
            ->pluck('total', 'category_id');

        // Get products per category in this promotion
        $promotionCategoryCounts = DB::table('category_products as cp')
            ->whereIn('cp.product_id', $product_ids)
            ->where('cp.status', 1)
            ->join('categories as c', 'cp.category_id', '=', 'c.id')
            ->groupBy('cp.category_id', 'c.name')
            ->select('cp.category_id', 'c.name', DB::raw('count(*) as count'))
            ->get();

        // Process categories
        foreach ($promotionCategoryCounts as $categoryCount) {
            if (
                isset($categoryTotals[$categoryCount->category_id]) &&
                $categoryCount->count === $categoryTotals[$categoryCount->category_id]
            ) {
                // Category is complete
                $categories[] = [
                    'id' => $categoryCount->category_id,
                    'name' => $categoryCount->name
                ];

                // Remove these products from products array
                $productsInCategory = DB::table('category_products')
                    ->where('category_id', $categoryCount->category_id)
                    ->where('status', 1)
                    ->pluck('product_id')
                    ->toArray();

                $products = array_filter($products, function ($product) use ($productsInCategory) {
                    return !in_array($product['id'], $productsInCategory);
                });
            }
        }

        $response = [
            'id' => $promotion->id,
            'name' => $promotion->name,
            'type' => $promotion->type,
            'description' => $promotion->description,
            'start_date' => $promotion->start_date,
            'end_date' => $promotion->end_date,
            'discount' => $promotion->discount,
            'status' => $promotion->status,
            'created_by' => $promotion->created_by,
            'created_at' => $promotion->created_at,
            'updated_by' => $promotion->updated_by,
            'updated_at' => $promotion->updated_at,
            'images' => $imageUrls,
            'categories' => array_values($categories),
            'products' => array_values($products)
        ];

        return response()->json($response, 200);
    }



    /**
     * @OA\Patch(
     *     path="/api/promotions/{id}",
     *     tags={"Promociones"},
     *     summary="Actualizar una promocion existente",
     *     description="Actualiza los detalles de una promocion existente basado en el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la promoción a actualizar",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para actualizar la promoción",
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Venta de invierno"),
     *             @OA\Property(property="type", type="string", example="%"),
     *             @OA\Property(property="description", type="string", example="20% descuento en toda la ropa de invierno"),
     *             @OA\Property(property="start_date", type="string", format="date-time", example="2024-12-01 15:30:00"),
     *             @OA\Property(property="end_date", type="string", format="date-time", example="2025-01-31 15:30:00"),
     *             @OA\Property(property="discount", type="number", format="decimal", example=20.00),
     *             @OA\Property(property="status", type="boolean", example=1),
     *             @OA\Property(
     *                 property="images",
     *                 type="array",
     *                 description="Arreglo de imágenes en formato base64 para agregar a la promoción",
     *                 @OA\Items(
     *                     type="string",
     *                     format="byte",
     *                     example="iVBORw0KGgoAAAANSUhEUgAA..."
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="deleted_images",
     *                 type="array",
     *                 description="Lista de nombres de imágenes a eliminar",
     *                 @OA\Items(
     *                     type="string",
     *                     example="1_img1.png"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Promoción actualizada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(
     *                 property="promotion",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="type", type="string"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="start_date", type="string", format="date-time"),
     *                 @OA\Property(property="end_date", type="string", format="date-time"),
     *                 @OA\Property(property="discount", type="number"),
     *                 @OA\Property(property="status", type="boolean"),
     *                 @OA\Property(property="created_by", type="string"),
     *                 @OA\Property(property="updated_by", type="string"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time"),
     *                 @OA\Property(
     *                     property="images",
     *                     type="array",
     *                     @OA\Items(type="string")
     *                 ),
     *                 @OA\Property(
     *                     property="categories",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="name", type="string")
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="products",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="name", type="string")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Promoción no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Promoción no encontrada")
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
     *             @OA\Property(property="error", type="string"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     */

    public function update(Request $request, string $id)
    {
        $promotion = Promotion::find($id);
        if (!$promotion) {
            return response()->json(['error' => 'Promoción no encontrada.'], 404);
        }

        // Define validation rules
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'type' => 'nullable|string|in:$,%',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d H:i:s|before_or_equal:end_date',
            'end_date' => 'nullable|date_format:Y-m-d H:i:s|after_or_equal:start_date',
            'status' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'nullable|string',
            'deleted_images' => 'nullable|array',
            'deleted_images.*' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            $data = $request->only(['name', 'type', 'description', 'start_date', 'end_date', 'discount', 'status']);
            $promotion->fill($data);
            $promotion->updated_by = Auth::user()->name;
            $promotion->updated_at = now();

            if (!$promotion->save()) {
                throw new \Exception('Failed to update the promotion.');
            }

            // Handle deleted images
            if ($request->has('deleted_images')) {
                foreach ($request->input('deleted_images') as $image) {
                    $imagePath = public_path("storage/images/promotions/{$image}");
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }

                // Rename remaining images sequentially
                $remainingImages = glob(public_path("storage/images/promotions/{$promotion->id}_img*.png"));
                foreach ($remainingImages as $key => $remainingImage) {
                    $newIndex = $key + 1;
                    $newImageName = "{$promotion->id}_img{$newIndex}.png";
                    $newImagePath = public_path("storage/images/promotions/{$newImageName}");

                    if ($remainingImage !== $newImagePath) {
                        rename($remainingImage, $newImagePath);
                    }
                }
            }

            // Handle new images
            if ($request->has('images')) {
                $existingImages = glob(public_path("storage/images/promotions/{$promotion->id}_img*.png"));
                $existingBase64 = array_map(function ($img) {
                    return base64_encode(file_get_contents($img));
                }, $existingImages);

                foreach ($request->input('images') as $base64Image) {
                    if (!empty($base64Image)) {
                        if (!in_array($base64Image, $existingBase64)) {
                            $n = count(glob(public_path("storage/images/promotions/{$promotion->id}_img*.png"))) + 1;
                            $imageName = "{$promotion->id}_img{$n}.png";
                            $imagePath = public_path("storage/images/promotions/{$imageName}");
                            file_put_contents($imagePath, base64_decode($base64Image));
                        }
                    }
                }
            }

            DB::commit();

            // Get updated promotion details
            $updatedPromotion = $this->show($promotion->id)->getOriginalContent();

            return response()->json([
                'message' => 'Promoción actualizada satisfactoriamente',
                'promotion' => $updatedPromotion
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'An error occurred while updating the promotion.',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Change the specified resource status to deactivate.
     */
    /**
     * @OA\Patch(
     *     path="/api/promotions/{id}/deactivate",
     *     tags={"Promociones"},
     *     summary="Desactivar una promocion",
     *     description="Actualiza el estado de una promocion a inactivo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la promoción a desactivar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Promoción desactivada con éxito.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Promoción desactivada con éxito.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Promoción no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Promoción no encontrada.")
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
        // Validate that the promotion exists
        $promotion = Promotion::find($id);
        if (!$promotion) {
            return response()->json(['error' => 'Promoción no encontrada.'], 404);
        }

        // Update the promotion status to inactive
        $promotion->update([
            'status' => 0,
            'updated_by' => Auth::user()->name,
            'updated_at' => now(),
        ]);

        // Return a response confirming deactivation
        return response()->json([
            'message' => 'Promoción desactivada satisfactoriamente.',
        ], 200);
    }

    /**
     * Change the specified resource status to activate.
     */
    /**
     * @OA\Patch(
     *     path="/api/promotions/{id}/activate",
     *     tags={"Promociones"},
     *     summary="activar una promocion",
     *     description="Actualiza el estado de una promocion a activo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la promoción a activar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Promoción activada con éxito.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Promoción activada con éxito.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Promoción no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Promoción no encontrada.")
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
        // Validate that the promotion exists
        $promotion = Promotion::find($id);
        if (!$promotion) {
            return response()->json(['error' => 'Promoción no encontrada.'], 404);
        }

        // Update the promotion status to active
        $promotion->update([
            'status' => 1,
            'updated_by' => Auth::user()->name,
            'updated_at' => now(),
        ]);

        // Return a response confirming activation
        return response()->json([
            'message' => 'Promoción activada satisfactoriamente.',
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/public/promotions",
     *     tags={"Promociones Públicas"},
     *     summary="Obtener promociones activas",
     *     description="Obtiene todas las promociones activas dentro del rango de fechas actual",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de promociones activas",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="type", type="string"),
     *                 @OA\Property(property="discount", type="number"),
     *                 @OA\Property(property="image", type="string", description="URL de la imagen representativa")
     *             )
     *         )
     *     )
     * )
     */
    public function getActivePromotions()
    {
        $currentDateTime = now();

        $activePromotions = DB::table('promotions')
            ->select('id', 'name', 'description', 'type', 'discount')
            ->where('status', true)
            ->where('start_date', '<=', $currentDateTime)
            ->where('end_date', '>=', $currentDateTime)
            ->get();

        $promotionsWithImages = $activePromotions->map(function ($promotion) {
            $imagePath = public_path('storage/images/promotions/');
            $files = File::files($imagePath);
            $imageUrl = null;

            // Get first image found for this promotion
            foreach ($files as $file) {
                if (preg_match('/^' . $promotion->id . '_img1\.(png|jpg|jpeg)$/', $file->getFilename())) {
                    $imageUrl = url('storage/images/promotions/' . $file->getFilename());
                    break;
                }
            }

            return [
                'id' => $promotion->id,
                'name' => $promotion->name,
                'description' => $promotion->description,
                'type' => $promotion->type,
                'discount' => $promotion->discount,
                'image' => $imageUrl
            ];
        });

        return response()->json($promotionsWithImages);
    }


}
