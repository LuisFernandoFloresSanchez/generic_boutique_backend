<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductPromotionController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/product-promotions",
     *     summary="Asigna promociones a productos",
     *     tags={"Promociones de productos"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="product_ids",
     *                 type="array",
     *                 @OA\Items(type="integer", example=1)
     *             ),
     *             @OA\Property(
     *                 property="promotion_ids",
     *                 type="array",
     *                 @OA\Items(type="integer", example=1)
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Promotions assigned to products successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Promotions assigned to products successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid input",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="error",
     *                 type="object",
     *                 example={
     *                     "product_ids": {"The selected product id is invalid."},
     *                     "promotion_ids": {"The selected promotion id is invalid."}
     *                 }
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Conflict: Promotion already assigned to product",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Promotion ID 1 is already assigned to Product ID 1")
     *         )
     *     )
     * )
     */
    public function assignPromotionsToProducts(Request $request)
    {
        // Validar los datos recibidos
        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'promotion_ids' => 'required|array|min:1',
            'promotion_ids.*' => 'exists:promotions,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 400);
        }

        $productIds = $request->input('product_ids');
        $promotionIds = $request->input('promotion_ids');

        // Verificar si alguna de las promociones ya está asignada a los productos
        foreach ($productIds as $productId) {
            foreach ($promotionIds as $promotionId) {
                $existingPromotion = DB::table('product_promotions')
                    ->where('product_id', $productId)
                    ->where('promotion_id', $promotionId)
                    ->exists();

                if ($existingPromotion) {
                    return response()->json([
                        'message' => "Promotion ID {$promotionId} is already assigned to Product ID {$productId}"
                    ], 409); // 409 Conflict
                }
            }
        }

        // Asignar las promociones a los productos si no hay conflicto
        foreach ($productIds as $productId) {
            $product = Product::find($productId);
            $product->promotions()->syncWithoutDetaching($promotionIds); // Evitar duplicados y asignar las promociones
        }

        return response()->json(['message' => 'Promociones asignadas a los productos satisfactoriamente'], 200);
    }

    /**
     * @OA\Put(
     *     path="/api/product-promotions/{promotionId}",
     *     summary="Actualiza los productos asignados a una promoción",
     *     tags={"Promociones de productos"},
     *     @OA\Parameter(
     *         name="promotionId",
     *         in="path",
     *         required=true,
     *         description="ID de la promoción",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="product_ids",
     *                 type="array",
     *                 description="Lista actualizada de IDs de productos",
     *                 @OA\Items(type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Productos actualizados exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Productos actualizados exitosamente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Promoción no encontrada",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error", type="string", example="Promoción no encontrada")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Error de validación",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="error",
     *                 type="object",
     *                 example={"product_ids": {"Los IDs de productos son inválidos"}}
     *             )
     *         )
     *     )
     * )
     */
    public function update(Request $request, $promotionId)
    {
        // Validate promotion exists
        $promotion = DB::table('promotions')->where('id', $promotionId)->first();
        if (!$promotion) {
            return response()->json(['error' => 'Promoción no encontrada'], 404);
        }

        // Validate input
        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            // Get new product IDs
            $newProductIds = $request->input('product_ids');

            // Update product_promotions table
            DB::table('product_promotions')
                ->where('promotion_id', $promotionId)
                ->update(['status' => 0]);

            foreach ($newProductIds as $productId) {
                DB::table('product_promotions')
                    ->updateOrInsert(
                        [
                            'product_id' => $productId,
                            'promotion_id' => $promotionId
                        ],
                        [
                            'status' => 1,
                            'updated_at' => now()
                        ]
                    );
            }

            DB::commit();

            return response()->json([
                'message' => 'Productos actualizados exitosamente'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al actualizar los productos',
                'message' => $e->getMessage()
            ], 500);
        }
    }

}
