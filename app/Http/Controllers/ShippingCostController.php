<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ShippingCostController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/public/shipping-costs",
     *     tags={"Costos de Envío Públicos"},
     *     summary="Obtener todos los costos de envío activos",
     *     description="Retorna la lista de todos los estados con sus costos de envío y días estimados de entrega",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de costos de envío",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="state", type="string", example="Ciudad de México"),
     *                 @OA\Property(property="cost", type="number", format="float", example=100.00),
     *                 @OA\Property(property="estimated_days", type="integer", example=2)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No se encontraron costos de envío",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="No hay costos de envío disponibles")
     *         )
     *     )
     * )
     */
    public function getPublicShippingCosts()
    {
        $shippingCosts = DB::table('shipping_costs')
            ->select('id', 'state', 'cost', 'estimated_days', 'status')
            ->where('status', 1)
            ->orderBy('state', 'asc')
            ->get();

        if ($shippingCosts->isEmpty()) {
            return response()->json(['message' => 'No hay costos de envío disponibles'], 404);
        }

        return response()->json($shippingCosts);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shipping-costs",
     *     tags={"Costos de Envío Admin"},
     *     summary="Obtener todos los costos de envío (Admin)",
     *     description="Retorna la lista completa de costos de envío incluyendo activos e inactivos",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista completa de costos de envío",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="state", type="string", example="Ciudad de México"),
     *                 @OA\Property(property="cost", type="number", format="float", example=100.00),
     *                 @OA\Property(property="estimated_days", type="integer", example=2),
     *                 @OA\Property(property="status", type="boolean", example=true),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autorizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="No autorizado")
     *         )
     *     )
     * )
     */
    public function getAllShippingCosts()
    {
        $shippingCosts = DB::table('shipping_costs')
            ->select('id', 'state', 'cost', 'estimated_days', 'status', 'created_at', 'updated_at')
            ->orderBy('state', 'asc')
            ->get();

        return response()->json($shippingCosts);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/shipping-costs/{id}",
     *     tags={"Costos de Envío Admin"},
     *     summary="Actualizar costo de envío",
     *     description="Actualiza los datos de un costo de envío específico",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del costo de envío",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="state", type="string", example="Ciudad de México"),
     *             @OA\Property(property="cost", type="number", format="float", example=120.00),
     *             @OA\Property(property="estimated_days", type="integer", example=3),
     *             @OA\Property(property="status", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Costo de envío actualizado exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Costo de envío actualizado exitosamente"),
     *             @OA\Property(
     *                 property="shipping_cost",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="state", type="string", example="Ciudad de México"),
     *                 @OA\Property(property="cost", type="number", format="float", example=120.00),
     *                 @OA\Property(property="estimated_days", type="integer", example=3),
     *                 @OA\Property(property="status", type="boolean", example=true)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Costo de envío no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Costo de envío no encontrado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Errores de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function updateShippingCost(Request $request, $id)
    {
        // Validar datos de entrada
        $validator = Validator::make($request->all(), [
            'state' => 'required|string|max:100',
            'cost' => 'required|numeric|min:0|max:9999.99',
            'estimated_days' => 'nullable|integer|min:1|max:30',
            'status' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Verificar si el costo de envío existe
        $shippingCost = DB::table('shipping_costs')->where('id', $id)->first();

        if (!$shippingCost) {
            return response()->json(['error' => 'Costo de envío no encontrado'], 404);
        }

        // Verificar si el estado ya existe en otro registro (evitar duplicados)
        $existingState = DB::table('shipping_costs')
            ->where('state', $request->state)
            ->where('id', '!=', $id)
            ->first();

        if ($existingState) {
            return response()->json(['error' => 'Ya existe un costo de envío para este estado'], 422);
        }

        // Actualizar el costo de envío
        DB::table('shipping_costs')
            ->where('id', $id)
            ->update([
                'state' => $request->state,
                'cost' => $request->cost,
                'estimated_days' => $request->estimated_days,
                'status' => $request->status,
                'updated_at' => now()
            ]);

        // Obtener el registro actualizado
        $updatedShippingCost = DB::table('shipping_costs')->where('id', $id)->first();

        return response()->json([
            'message' => 'Costo de envío actualizado exitosamente',
            'shipping_cost' => $updatedShippingCost
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/shipping-costs/{id}",
     *     tags={"Costos de Envío Admin"},
     *     summary="Obtener un costo de envío específico",
     *     description="Retorna los detalles de un costo de envío por su ID",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del costo de envío",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Detalles del costo de envío",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="state", type="string", example="Ciudad de México"),
     *             @OA\Property(property="cost", type="number", format="float", example=100.00),
     *             @OA\Property(property="estimated_days", type="integer", example=2),
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="created_at", type="string", format="date-time"),
     *             @OA\Property(property="updated_at", type="string", format="date-time")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Costo de envío no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Costo de envío no encontrado")
     *         )
     *     )
     * )
     */
    public function getShippingCost($id)
    {
        $shippingCost = DB::table('shipping_costs')->where('id', $id)->first();

        if (!$shippingCost) {
            return response()->json(['error' => 'Costo de envío no encontrado'], 404);
        }

        return response()->json($shippingCost);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/shipping-costs/update-all",
     *     tags={"Costos de Envío Admin"},
     *     summary="Actualizar todos los costos de envío",
     *     description="Actualiza el costo y días estimados de todos los estados de la república con los mismos valores",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="cost", type="number", format="float", example=120.00, description="Costo de envío para todos los estados"),
     *             @OA\Property(property="estimated_days", type="integer", example=3, description="Días estimados de entrega para todos los estados")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Todos los costos de envío actualizados exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Todos los costos de envío han sido actualizados exitosamente"),
     *             @OA\Property(property="updated_count", type="integer", example=32, description="Número de registros actualizados"),
     *             @OA\Property(property="new_cost", type="number", format="float", example=120.00),
     *             @OA\Property(property="new_estimated_days", type="integer", example=3)
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Errores de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error al actualizar los costos de envío")
     *         )
     *     )
     * )
     */
    public function updateAllShippingCosts(Request $request)
    {
        // Validar datos de entrada
        $validator = Validator::make($request->all(), [
            'cost' => 'required|numeric|min:0|max:9999.99',
            'estimated_days' => 'required|integer|min:1|max:30'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // Actualizar todos los costos de envío
            $updatedCount = DB::table('shipping_costs')
                ->update([
                    'cost' => $request->cost,
                    'estimated_days' => $request->estimated_days,
                    'updated_at' => now()
                ]);

            return response()->json([
                'message' => 'Todos los costos de envío han sido actualizados exitosamente',
                'updated_count' => $updatedCount,
                'new_cost' => $request->cost,
                'new_estimated_days' => $request->estimated_days
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al actualizar los costos de envío',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
