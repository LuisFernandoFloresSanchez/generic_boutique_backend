<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(
 *     name="Categorias",
 *     description="Endpoints de categorias"
 * )
 */
class CategoryController extends Controller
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
     * Lists all categories with filtering and sorting capabilities.
     * 
     */
    /**
     * @OA\Get(
     *     path="/api/categories",
     *     tags={"Categorias"},
     *     summary="Lista todas las categorias con capacidades de filtrado y ordenamiento",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filtrar categorias por nombre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrar categorias por estado (true para activo [1], false para inactivo [0])",
     *         required=false,
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Criterios de ordenamiento (name)",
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
     *         description="Número de categorias por página",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de categorias",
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
     *                 property="categories",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Category")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No Content",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="error",
     *                 type="string",
     *                 example="No se encontraron categorias."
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
        $allowedSortFields = ['name', 'status'];


        // Validate dates with specific format
        $request->validate([
            'sort_by' => [
                'nullable',
                'in:' . implode(',', $allowedSortFields), // Verifies that sort_by is in the allowed fields
            ],
        ]);

        $query = Category::query();

        // Apply filters
        if ($request->has('name')) {
            $query->where('name', 'like', '%' . $request->input('name') . '%');
        }

        if ($request->has('status')) {
            // Convert the status value to an integer
            $status = $request->input('status');
            $statusValue = ($status === 'true') ? 1 : ($status === 'false' ? 0 : null);

            if ($statusValue !== null) {
                $query->where('status', $statusValue);
            }
        }

        // Validate and apply sorting
        $sortBy = $request->input('sort_by', 'id');
        $order = $request->input('order', 'asc');

        // Sort the results
        $validSortBy = ['name', 'status'];
        if (!in_array($sortBy, $validSortBy)) {
            $sortBy = 'name'; // Valor por defecto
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
        $categories = $query->paginate($perPage, ['*'], 'page', $page);

        // Prepare the response data
        $categoriesData = $categories->items();

        foreach ($categoriesData as &$category) {
            // Generar URLs para las imágenes
            $imageUrls = [];
            $imagePath = public_path('storage/images/categories/');
            $files = File::files($imagePath);
            // Obtener todos los archivos en el directorio 'categories'
            $imageCount = 1;
            foreach ($files as $file) {
                // Extraer solo el nombre del archivo, sin la ruta completa

                // Buscar imágenes que sigan el patrón de nombre "(category_id)_img(n)" para .png, .jpg o .jpeg
                if (preg_match('/^' . $category->id . '_img\d+\.(png|jpg|jpeg)$/', $file->getFilename())) {
                    $imageUrls[] = url('/storage/images/categories/' . $file->getFilename());
                    $imageCount++;

                }
            }

            // Asigna las imágenes encontradas a la categoría actual
            $category->images = $imageUrls;
        }

        // Return the paginated result
        return response()->json([
            'current_page' => $categories->currentPage(),
            'total_pages' => $categories->lastPage(),
            'total_items' => $categories->total(),
            'categories' => $categoriesData,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/categories",
     *     summary="Crear una nueva categoria",
     *     description="Crea una nueva categoria para los productos.",
     *     tags={"Categorias"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para crear la categoria.",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre de la categoria",
     *                 example="Nombre de la categoria creada"
     *             ),
     *             @OA\Property(
     *                 property="images",
     *                 type="array",
     *                 description="Arreglo de imágenes en formato base64 para agregar a la categoria",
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
     *         description="Categoria creada con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Categoria creada con éxito."),
     *             @OA\Property(property="category", ref="#/components/schemas/Category")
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

        // Validate enrty data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:categories,name',
            'images' => 'required|array'
        ]);

        // return error validation if exist a error
        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 400);
        }

        // begin transaction in database
        DB::beginTransaction();

        try {
            // Crear el producto
            $category = Category::create([
                'name' => $request->name
            ]);

            $imageUrls = [];

            // Procesar las imágenes
            foreach ($images as $index => $base64Image) {
                if (!is_string($base64Image)) {
                    throw new \Exception("La imagen en base64 no es una cadena válida.");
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
                    throw new \Exception("La imagen base64 está mal formada.");
                }

                $imageData = $imageParts[1];
                if (!$imageData) {
                    throw new \Exception("La imagen base64 no tiene datos.");
                }

                // Definir nombre y ruta de la imagen
                $imageName = "{$category->id}_img" . ($index + 1) . ".png";
                $imagePath = public_path('storage/images/categories/' . $imageName);

                // Decodificar la imagen base64 y guardar
                file_put_contents($imagePath, base64_decode($imageData));

                // Generar la URL pública de la imagen
                $publicImageUrl = env('APP_URL_LOCAL') . '/storage/images/categories/' . $imageName;

                // Agregar la URL al arreglo
                $imageUrls[] = $publicImageUrl;
            }

            // Confirmar la transacción
            DB::commit();

            // Devolver la respuesta con las imágenes
            return response()->json([
                'message' => 'Categoria creada satisfactoriamente',
                'categories' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'created_at' => $category->created_at,
                    'updated_at' => $category->updated_at,
                    'images' => $imageUrls
                ]
            ], 201);
        } catch (\Exception $e) {
            // rollback transaction
            DB::rollBack();

            // return response error
            return response()->json([
                'error' => 'An error occurred while creating the category.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @OA\Get(
     *     path="/api/categories/{id}",
     *     tags={"Categorias"},
     *     summary="Obtener detalles de la categoria",
     *     description="Recuperar los detalles de una categoria basado en el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la categoria a recuperar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Categoria encontrada con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Categoria encontrada con éxito."),
     *             @OA\Property(property="product", ref="#/components/schemas/Category")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Categoria no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Categoria no encontrada.")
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
        // Validate that the category exists
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['error' => 'Categoria no encontrada.'], 404);
        }

        // Generate URLs for images based on color
        $imageUrls = [];
        $imagePath = public_path('storage/images/categories/');
        $files = File::files($imagePath);

        foreach ($files as $file) {
            if (preg_match('/^' . $category->id . '_img\d+' . '\.(png|jpg|jpeg)$/', $file->getFilename())) {
                $imageUrls[] = url('storage/images/categories/' . $file->getFilename());
            }
        }

        // Prepare the response data
        $response = [
            'id' => $category->id,
            'name' => $category->name,
            'status' => $category->status,
            'created_at' => $category->created_at,
            'updated_at' => $category->updated_at,
            'images' => $imageUrls,
        ];

        // Return the product details
        return response()->json($response, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * @OA\Patch(
     *     path="/api/categories/{id}",
     *     tags={"Categorias"},
     *     summary="Actualizar una categoria existente",
     *     description="Actualiza el nombre y el status de una categoria existente basado en el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la categoria a actualizar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para actualizar de la categoria",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre de la categoria",
     *                 example="Nombre de la categoria actualizada"
     *             ),
     *             @OA\Property(
     *                 property="status",
     *                 type="boolean",
     *                 description="Status de la categoria",
     *                 example = 1
     *             ),
     *             @OA\Property(
     *                 property="images",
     *                 type="array",
     *                 description="Arreglo de imágenes en formato base64 para agregar a la categoria",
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
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Categoria actualizada exitosamente",
     *         @OA\JsonContent(
     *            @OA\Property(
     *                 property="category",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Category")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Categoria no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Categoria no encontrada.")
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
        // Validate that the product exists
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['error' => 'Categoria no encontrada.'], 404);
        }

        // Define validation rules
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string',
            'status' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'nullable|string',
            'deleted_images' => 'nullable|array',
            'deleted_images.*' => 'nullable|string',
        ]);

        // Check for validation errors
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        // Start a database transaction
        DB::beginTransaction();

        try {
            // Update only the fields that are present in the request
            $data = $request->only(['name', 'status']);

            $category->fill($data);
            Log::info('Datos preparados para guardar la categoría:', $category->toArray());

            // Update the updated_by and updated_at fields
            $category->updated_at = now();

            // Save the product
            if (!$category->save()) {
                throw new \Exception('Fallo al actualizar la categoria.');
            }

            // Manejar imágenes eliminadas
            if ($request->has('deleted_images')) {
                foreach ($request->input('deleted_images') as $image) {
                    $imagePath = public_path("storage/images/categories/{$image}");

                    // Verificar si la imagen existe
                    if (file_exists($imagePath)) {
                        // Eliminar la imagen
                        unlink($imagePath);
                    }
                }

                // Después de eliminar, renombrar las imágenes restantes
                $remainingImages = glob(public_path("storage/images/categories/{$category->id}_img*.png"));

                // Renombrar las imágenes restantes después de la eliminación
                foreach ($remainingImages as $key => $remainingImage) {
                    // Obtener el nuevo índice
                    $newIndex = $key + 1; // Comenzar desde 1
                    $newImageName = "{$category->id}_img{$newIndex}.png";
                    $newImagePath = public_path("storage/images/categories/{$newImageName}");

                    // Si el nombre actual no coincide con el nuevo nombre, renombrar
                    if ($remainingImage !== $newImagePath) {
                        rename($remainingImage, $newImagePath);
                    }
                }
            }

            // Manejar imágenes
            if ($request->has('images')) {
                // Obtener imágenes existentes para la categoría
                $existingImages = glob(public_path("storage/images/categories/{$category->id}_img*.png"));

                // Convertir imágenes existentes a base64 para comparación
                $existingBase64 = array_map(function ($img) {
                    return base64_encode(file_get_contents($img));
                }, $existingImages);

                // Manejar nuevas imágenes
                foreach ($request->input('images') as $base64Image) {
                    // Validar que la imagen base64 no esté vacía
                    if (!empty($base64Image)) {
                        // Verificar si ya existe la imagen
                        if (!in_array($base64Image, $existingBase64)) {
                            // Recalcular el valor de $n en cada iteración
                            $n = count(glob(public_path("storage/images/categories/{$category->id}_img*.png"))) + 1;

                            // Crear un nombre único para la nueva imagen
                            $imageName = "{$category->id}_img{$n}.png";
                            $imagePath = public_path("storage/images/categories/{$imageName}");

                            // Guardar la imagen
                            file_put_contents($imagePath, base64_decode($base64Image));
                        }
                    }
                }
            }

            // Commit the transaction
            DB::commit();

            // Llamar al método show para obtener los detalles del producto actualizado
            $categoryDetails = $this->show($category->id)->getOriginalContent();

            return response()->json([
                'message' => 'Category updated successfully',
                'product' => $categoryDetails,
            ], 200);

        } catch (\Exception $e) {
            // Rollback the transaction
            DB::rollBack();

            // Return error response with appropriate status code
            return response()->json([
                'error' => 'Un error ocurrio mientras se actualizaba la categoria',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/categories/{id}/deactivate",
     *     tags={"Categorias"},
     *     summary="Desactivar una categoria",
     *     description="Actualiza el estado de una categoria a inactivo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la categoria a desactivar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Categoria desactivada con éxito.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Categoria desactivada con éxito.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No se puede desactivar la categoría",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="No se puede desactivar la categoría"),
     *             @OA\Property(property="message", type="string", example="Existen productos con esta categoría que tienen stock disponible"),
     *             @OA\Property(property="products_with_stock", type="array", @OA\Items(type="string", example="Camisa Azul")),
     *             @OA\Property(property="total_products", type="integer", example=3)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Categoria no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Categoria no encontrada.")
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
        // Validate that the category exists
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['error' => 'Categoria no encontrada.'], 404);
        }

        // Verificar si hay productos con esta categoría que tengan stock disponible
        $productsWithStock = DB::table('category_products as cp')
            ->join('products as p', 'cp.product_id', '=', 'p.id')
            ->join('size_products as sp', 'p.id', '=', 'sp.product_id')
            ->where('cp.category_id', $id)
            ->where('cp.status', 1) // Categoría activa en el producto
            ->where('p.status', 1) // Producto activo
            ->where('sp.status', 1) // Size product activo
            ->where('sp.stock', '>', 0) // Con stock disponible
            ->select('p.id', 'p.name', DB::raw('SUM(sp.stock) as total_stock'))
            ->groupBy('p.id', 'p.name')
            ->having('total_stock', '>', 0)
            ->get();

        if ($productsWithStock->isNotEmpty()) {
            $productNames = $productsWithStock->pluck('name')->toArray();
            return response()->json([
                'error' => 'No se puede desactivar la categoría',
                'message' => 'Existen productos con esta categoría que tienen stock disponible',
                'products_with_stock' => $productNames,
                'total_products' => $productsWithStock->count()
            ], 400);
        }

        // Update the category status to inactive
        $category->update([
            'status' => 0,
            'updated_at' => now(),
        ]);

        // Return a response confirming deactivation
        return response()->json([
            'message' => 'Categoria desactivada satisfactoriamente.',
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/categories/{id}/activate",
     *     tags={"Categorias"},
     *     summary="Activar una categoria",
     *     description="Actualiza el estado de la categoria a activo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la categoria a activar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Categoria activada exitosamente.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Categoria activada exitosamente.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Categoria no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Categoria no encontrada.")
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
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['error' => 'Categoria no encontrada.'], 404);
        }

        // Update the product status to active
        $category->update([
            'status' => 1,
            'updated_at' => now(),
        ]);

        // Return response confirming the activation
        return response()->json([
            'message' => 'Categoria activada exitosamente.',
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/public/categories",
     *     tags={"Categorías Públicas"},
     *     summary="Obtener categorías activas",
     *     description="Obtiene todas las categorías activas con sus imágenes",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de categorías activas",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Ropa Deportiva"),
     *                 @OA\Property(
     *                     property="images",
     *                     type="array",
     *                     @OA\Items(
     *                         type="string",
     *                         example="http://example.com/storage/images/categories/1_img1.png"
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getActiveCategories()
    {
        $categories = Category::where('status', 1)->get();

        $categoriesWithImages = $categories->map(function ($category) {
            $imageUrls = [];
            $imagePath = public_path('storage/images/categories/');
            $files = File::files($imagePath);

            foreach ($files as $file) {
                if (preg_match('/^' . $category->id . '_img\d+\.(png|jpg|jpeg)$/', $file->getFilename())) {
                    $imageUrls[] = url('storage/images/categories/' . $file->getFilename());
                }
            }

            return [
                'id' => $category->id,
                'name' => $category->name,
                'images' => $imageUrls
            ];
        });

        return response()->json($categoriesWithImages);
    }

}
