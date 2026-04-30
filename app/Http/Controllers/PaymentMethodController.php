<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentMethodController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/payment-methods",
     *     tags={"Métodos de Pago"},
     *     summary="Listar métodos de pago activos",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de métodos de pago",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="type", type="string"),
     *                 @OA\Property(property="details", type="string"),
     *                 @OA\Property(property="status", type="boolean")
     *             )
     *         )
     *     )
     * )
     */
    public function index()
    {
        $paymentMethods = PaymentMethod::all();
        return response()->json($paymentMethods);
    }

    /**
     * @OA\Patch(
     *     path="/api/payment-methods/{id}/toggle-status",
     *     tags={"Métodos de Pago"},
     *     summary="Activar/Desactivar método de pago",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Estado actualizado exitosamente"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Método de pago no encontrado"
     *     )
     * )
     */
    public function toggleStatus($id)
    {
        $paymentMethod = PaymentMethod::findOrFail($id);
        $paymentMethod->status = !$paymentMethod->status;
        $paymentMethod->save();

        return response()->json([
            'message' => 'Estado actualizado exitosamente',
            'status' => $paymentMethod->status
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/payment-methods/add",
     *     tags={"Métodos de Pago"},
     *     summary="Agregar un nuevo método de pago",
     *     description="Permite agregar un método de pago proporcionando el tipo, detalles y estado inicial.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"type", "details"},
     *             @OA\Property(property="type", type="string", example="Tarjeta de Crédito"),
     *             @OA\Property(property="details", type="string", example="Visa, MasterCard, etc."),
     *             @OA\Property(property="status", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Método de pago creado exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="type", type="string", example="Tarjeta de Crédito"),
     *             @OA\Property(property="details", type="string", example="Visa, MasterCard, etc."),
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="created_at", type="string", example="2025-01-04T12:00:00Z"),
     *             @OA\Property(property="updated_at", type="string", example="2025-01-04T12:00:00Z")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Datos inválidos",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error", type="string", example="Faltan datos requeridos.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error", type="string", example="Error al crear el método de pago.")
     *         )
     *     )
     * )
     */
    public function addMethod(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string|max:50',
            'details' => 'required|string',
            'status' => 'nullable|boolean',
        ]);

        try {
            $paymentMethod = PaymentMethod::create([
                'type' => $validated['type'],
                'details' => $validated['details'],
                'status' => $validated['status'] ?? true, // Default the method is active
            ]);

            return response()->json($paymentMethod, 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al crear el método de pago.'], 500);
        }
    }
    /**
     * @OA\Put(
     *     path="/api/payment-methods/{id}",
     *     tags={"Métodos de Pago"},
     *     summary="Modificar un método de pago existente",
     *     description="Permite modificar el tipo, los detalles o el estado de un método de pago existente.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer"),
     *         description="ID del método de pago a modificar"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="type", type="string", example="Tarjeta de Débito"),
     *             @OA\Property(property="details", type="string", example="Visa, MasterCard, etc."),
     *             @OA\Property(property="status", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Método de pago actualizado exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="type", type="string", example="Tarjeta de Débito"),
     *             @OA\Property(property="details", type="string", example="Visa, MasterCard, etc."),
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="updated_at", type="string", example="2025-01-04T12:00:00Z")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Método de pago no encontrado",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error", type="string", example="Método de pago no encontrado.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Datos inválidos",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error", type="string", example="Datos de entrada inválidos.")
     *         )
     *     )
     * )
     */
    public function updateMethod(Request $request, $id)
    {
        $validated = $request->validate([
            'type' => 'nullable|string|max:50',
            'details' => 'nullable|string',
            'status' => 'nullable|boolean',
        ]);

        $paymentMethod = PaymentMethod::find($id);

        if (!$paymentMethod) {
            return response()->json(['error' => 'Método de pago no encontrado.'], 404);
        }

        $paymentMethod->update($validated);

        return response()->json($paymentMethod);
    }

    /**
     * @OA\Get(
     *     path="/api/payment-methods/user",
     *     tags={"Métodos de Pago"},
     *     summary="Obtener métodos de pago activos para usuarios",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de métodos de pago activos",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="type", type="string", example="card"),
     *                 @OA\Property(property="details", type="object")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No se encontraron métodos de pago",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="No se han encontrado métodos de pago activos.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error al obtener los métodos de pago",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="error", type="string", example="Error al obtener los métodos de pago"),
     *             @OA\Property(property="message", type="string", example="Detalles del error...")
     *         )
     *     )
     * )
     */
    public function showUserMethod()
    {
        try {
            $paymentMethods = DB::table('payment_methods')
                ->select('id', 'type', 'details')
                ->where('status', 1)
                ->get();

            if ($paymentMethods->isEmpty()) {
                return response()->json(['message' => 'No se han encontrado métodos de pago activos.'], 404);
            }

            return response()->json([
                'success' => true,
                'payment_methods' => $paymentMethods,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener los métodos de pago',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
