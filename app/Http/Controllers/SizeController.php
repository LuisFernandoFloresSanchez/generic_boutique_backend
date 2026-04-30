<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Size;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Tag(
 *     name="Tallas",
 *     description="Endpoints de Tallas"
 * )
 */
class SizeController extends Controller
{
    /**
     * Lists all sizes with filtering and sorting capabilities.
     * 
     */
    /**
     * @OA\Get(
     *     path="/api/sizes",
     *     tags={"Tallas"},
     *     summary="Lista todas las tallas con capacidades de filtrado y ordenamiento",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filtrar tallas por nombre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="description",
     *         in="query",
     *         description="Filtrar tallas por descripción",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrar tallas por estado (true para activo [1], false para inactivo [0])",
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
     *         description="Número de tallas por página",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de tallas",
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
     *                 property="sizes",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Size")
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
     *                 example="No se encontraron tallas."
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
        $allowedSortFields = ['name', 'description'];


        // Validate dates with specific format
        $request->validate([
            'sort_by' => [
                'nullable',
                'in:' . implode(',', $allowedSortFields), // Verifies that sort_by is in the allowed fields
            ],
        ]);

        $query = Size::query();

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

        // Validate and apply sorting
        $sortBy = $request->input('sort_by', 'id');
        $order = $request->input('order', 'asc');

        // Sort the results
        $validSortBy = ['name'];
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
        $sizes = $query->paginate($perPage, ['*'], 'page', $page);

        // Prepare the response data
        $sizesData = $sizes->items();

        // Return the paginated result
        return response()->json([
            'current_page' => $sizes->currentPage(),
            'total_pages' => $sizes->lastPage(),
            'total_items' => $sizes->total(),
            'tallas' => $sizesData,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/sizes",
     *     summary="Crear una nueva talla",
     *     description="Crea una nueva talla para los productos.",
     *     tags={"Tallas"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para crear la talla.",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre de la talla",
     *                 example="S"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 description="Descripción de la talla",
     *                 example="Small size"
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Talla creada con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Talla creada con éxito."),
     *             @OA\Property(property="size", ref="#/components/schemas/Size")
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

        // Validate enrty data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:sizes,name',
            'description' => 'required|string|unique:sizes,description'
        ], [
            'name.unique' => 'NAME_ALREADY_EXISTS',
            'description.unique' => 'DESCRIPTION_ALREADY_EXISTS'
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
            $size = Size::create([
                'name' => $request->name,
                'description' => $request->description
            ]);

            // Confirmar la transacción
            DB::commit();

            // Devolver la respuesta
            return response()->json([
                'message' => 'Talla creada satisfactoriamente',
                'sizes' => [
                    'id' => $size->id,
                    'name' => $size->name,
                    'description' => $size->description,
                    'created_at' => $size->created_at,
                    'updated_at' => $size->updated_at,
                ]
            ], 201);
        } catch (\Exception $e) {
            // rollback transaction
            DB::rollBack();

            // return response error
            return response()->json([
                'error' => 'An error occurred while creating the size.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @OA\Get(
     *     path="/api/sizes/{id}",
     *     tags={"Tallas"},
     *     summary="Obtener detalles de la talla",
     *     description="Recuperar los detalles de una talla basado en el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la talla a recuperar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Talla encontrada con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Talla encontrada con éxito."),
     *             @OA\Property(property="size", ref="#/components/schemas/Size")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Talla no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Talla no encontrada.")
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
        // Validate that the size exists
        $size = Size::find($id);
        if (!$size) {
            return response()->json(['error' => 'Talla no encontrada.'], 404);
        }

        // Prepare the response data
        $response = [
            'id' => $size->id,
            'name' => $size->name,
            'description' => $size->description,
            'status' => $size->status,
            'created_at' => $size->created_at,
            'updated_at' => $size->updated_at,
        ];

        // Return the product details
        return response()->json($response, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * @OA\Patch(
     *     path="/api/sizes/{id}",
     *     tags={"Tallas"},
     *     summary="Actualizar una talla existente",
     *     description="Actualiza el nombre, la descripción y el status de una talla existente basado en el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la talla a actualizar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Datos para actualizar de la talla",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Nombre de la talla",
     *                 example="Nombre de la talla actualizada"
     *             ),
     *             @OA\Property(
     *                 property="description",
     *                 type="string",
     *                 description="Descripción de la talla",
     *                 example="Nombre de la talla actualizada"
     *             ),
     *             @OA\Property(
     *                 property="status",
     *                 type="boolean",
     *                 description="Status de la talla",
     *                 example = 1
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Talla actualizada exitosamente",
     *         @OA\JsonContent(
     *            @OA\Property(
     *                 property="size",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Size")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Talla no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Talla no encontrada.")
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
     *             @OA\Property(property="error", type="string", example="An error occurred while updating the size"),
     *             @OA\Property(property="message", type="string", example="Detailed error message")
     *         )
     *     )
     * )
     */
    public function update(Request $request, string $id)
    {
        // Validate that the product exists
        $size = Size::find($id);
        if (!$size) {
            return response()->json(['error' => 'Talla no encontrada.'], 404);
        }

        // Define validation rules
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|unique:sizes,name,' . $id,
            'description' => 'nullable|string|unique:sizes,description,' . $id,
            'status' => 'nullable|boolean',
        ], [
            'name.unique' => 'NAME_ALREADY_EXISTS',
            'description.unique' => 'DESCRIPTION_ALREADY_EXISTS'
        ]);


        // Check for validation errors
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        // Start a database transaction
        DB::beginTransaction();

        try {
            // Update only the fields that are present in the request
            $data = $request->only(['name', 'description', 'status']);

            $size->fill($data);
            Log::info('Datos preparados para guardar la talla:', $size->toArray());

            // Update the updated_by and updated_at fields
            $size->updated_at = now();

            // Save the product
            if (!$size->save()) {
                throw new \Exception('Fallo al actualizar la talla.');
            }

            // Commit the transaction
            DB::commit();

            // Llamar al método show para obtener los detalles del producto actualizado
            $sizeDetails = $this->show($size->id)->getOriginalContent();

            return response()->json([
                'message' => 'Size updated successfully',
                'size' => $sizeDetails,
            ], 200);

        } catch (\Exception $e) {
            // Rollback the transaction
            DB::rollBack();

            // Return error response with appropriate status code
            return response()->json([
                'error' => 'Un error ocurrio mientras se actualizaba la talla',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/sizes/{id}/deactivate",
     *     tags={"Tallas"},
     *     summary="Desactivar una talla",
     *     description="Actualiza el estado de una talla a inactivo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la talla a desactivar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Talla desactivada con éxito.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Talla desactivada con éxito.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="No se puede desactivar la talla",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="No se puede desactivar la talla"),
     *             @OA\Property(property="message", type="string", example="Existen productos con esta talla que tienen stock disponible"),
     *             @OA\Property(
     *                 property="products_with_stock", 
     *                 type="array", 
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="product_name", type="string", example="Camisa Azul"),
     *                     @OA\Property(property="color", type="string", example="Azul"),
     *                     @OA\Property(property="stock", type="integer", example=5)
     *                 )
     *             ),
     *             @OA\Property(property="total_products", type="integer", example=3)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Talla no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Talla no encontrada.")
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
        // Validate that the size exists
        $size = Size::find($id);
        if (!$size) {
            return response()->json(['error' => 'Talla no encontrada.'], 404);
        }

        // Verificar si hay productos con esta talla que tengan stock disponible
        $productsWithStock = DB::table('size_products as sp')
            ->join('products as p', 'sp.product_id', '=', 'p.id')
            ->where('sp.size_id', $id)
            ->where('sp.status', 1) // Size product activo
            ->where('p.status', 1) // Producto activo
            ->where('sp.stock', '>', 0) // Con stock disponible
            ->select('p.id', 'p.name', 'sp.stock', 'sp.colorName')
            ->get();

        if ($productsWithStock->isNotEmpty()) {
            $productDetails = $productsWithStock->map(function ($product) {
                return [
                    'product_name' => $product->name,
                    'color' => $product->colorName,
                    'stock' => $product->stock
                ];
            })->toArray();

            return response()->json([
                'error' => 'No se puede desactivar la talla',
                'message' => 'Existen productos con esta talla que tienen stock disponible',
                'products_with_stock' => $productDetails,
                'total_products' => $productsWithStock->count()
            ], 400);
        }

        // Update the size status to inactive
        $size->update([
            'status' => 0,
            'updated_at' => now(),
        ]);

        // Return a response confirming deactivation
        return response()->json([
            'message' => 'Talla desactivada satisfactoriamente.',
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/sizes/{id}/activate",
     *     tags={"Tallas"},
     *     summary="Activar una talla",
     *     description="Actualiza el estado de la talla a activo según el ID proporcionado.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la talla a activar",
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Talla activada exitosamente.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Talla activada exitosamente.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Talla no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Talla no encontrada.")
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
        // Validate that the size exists
        $size = Size::find($id);
        if (!$size) {
            return response()->json(['error' => 'Talla no encontrada.'], 404);
        }

        // Update the size status to active
        $size->update([
            'status' => 1,
            'updated_at' => now(),
        ]);

        // Return response confirming the activation
        return response()->json([
            'message' => 'Talla activada exitosamente.',
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/sizes/active",
     *     tags={"Tallas"},
     *     summary="Obtener todas las tallas activas",
     *     description="Recupera la lista de todas las tallas que están activas en el sistema",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de tallas activas",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="sizes",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Size")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No hay tallas activas",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="No se encontraron tallas activas")
     *         )
     *     )
     * )
     */
    public function getActiveSizes()
    {
        $activeSizes = Size::where('status', 1)
            ->orderBy('name', 'asc')
            ->get();

        if ($activeSizes->isEmpty()) {
            return response()->json([
                'message' => 'No se encontraron tallas activas'
            ], 204);
        }

        return response()->json([
            'sizes' => $activeSizes
        ], 200);
    }

}
