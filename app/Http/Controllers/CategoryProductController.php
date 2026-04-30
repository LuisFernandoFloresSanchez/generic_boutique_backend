<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CategoryProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class CategoryProductController extends Controller
{

    /**
     * @OA\Post(
     *     path="/api/categories/products/filter",
     *     tags={"Categorias"},
     *     summary="Obtener productos por múltiples categorías",
     *     description="Retorna los IDs de productos que pertenecen a las categorías especificadas",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="category_ids",
     *                 type="array",
     *                 @OA\Items(type="integer"),
     *                 example={1, 2, 3}
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de IDs de productos encontrados",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="product_ids",
     *                 type="array",
     *                 @OA\Items(type="integer"),
     *                 example={1, 4, 7, 10}
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Error en la solicitud",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Debe proporcionar al menos una categoría")
     *         )
     *     )
     * )
     */
    public function getProductsByCategories(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_ids' => 'required|array',
            'category_ids.*' => 'required|integer|exists:categories,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 400);
        }

        $categoryIds = $request->category_ids;

        $productIds = CategoryProduct::whereIn('category_id', $categoryIds)
            ->where('category_products.status', 1)
            ->join('products', 'category_products.product_id', '=', 'products.id')
            ->where('products.status', 1)
            ->distinct()
            ->pluck('category_products.product_id')
            ->toArray();

        return response()->json([
            'product_ids' => $productIds
        ], 200);
    }

}