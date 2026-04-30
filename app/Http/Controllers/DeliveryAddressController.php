<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DeliveryAddressController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/delivery-addresses",
     *     tags={"Direcciones de Entrega"},
     *     summary="Crear nueva dirección de entrega",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="user_id", type="integer", example=1),
     *             @OA\Property(property="address_name", type="string", example="Casa"),
     *             @OA\Property(property="address", type="string", example="Calle Principal"),
     *             @OA\Property(property="external_number", type="integer", example=123),
     *             @OA\Property(property="internal_number", type="integer", example=456),
     *             @OA\Property(property="neighborhood", type="string", example="Centro"),
     *             @OA\Property(property="references", type="string", example="Frente al parque"),
     *             @OA\Property(property="state", type="string", example="Jalisco"),
     *             @OA\Property(property="city", type="string", example="Guadalajara"),
     *             @OA\Property(property="postal_code", type="string", example="44100"),
     *             @OA\Property(property="phone", type="string", example="3312345678"),
     *             @OA\Property(property="delivery_person", type="string", example="Juan Pérez"),
     *             @OA\Property(property="is_default", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Dirección creada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Dirección creada exitosamente"),
     *             @OA\Property(property="address", type="object")
     *         )
     *     )
     * )
     */

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'address_name' => 'nullable|string|max:255',
            'address' => 'required|string|max:255',
            'external_number' => 'required|integer',
            'internal_number' => 'nullable|integer',
            'neighborhood' => 'required|string|max:255',
            'references' => 'nullable|string|max:255',
            'state' => 'required|string|max:50',
            'city' => 'required|string|max:50',
            'postal_code' => 'required|string|max:10',
            'phone' => 'nullable|string|max:20',
            'delivery_person' => 'nullable|string|max:255',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            if ($request->is_default) {
                // Set all other addresses as non-default
                DB::table('delivery_addresses')
                    ->where('user_id', $request->user_id)
                    ->update(['is_default' => false]);
            }

            $address = DB::table('delivery_addresses')->insertGetId([
                'user_id' => $request->user_id,
                'address_name' => $request->address_name,
                'address' => $request->address,
                'external_number' => $request->external_number,
                'internal_number' => $request->internal_number,
                'neighborhood' => $request->neighborhood,
                'references' => $request->references,
                'state' => $request->state,
                'city' => $request->city,
                'postal_code' => $request->postal_code,
                'phone' => $request->phone,
                'delivery_person' => $request->delivery_person,
                'is_default' => $request->is_default ?? false,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::commit();

            $createdAddress = DB::table('delivery_addresses')->find($address);

            return response()->json([
                'message' => 'Dirección creada exitosamente',
                'address' => $createdAddress
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al crear la dirección',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/delivery-addresses/{id}",
     *     tags={"Direcciones de Entrega"},
     *     summary="Actualizar dirección de entrega existente",
     *     security={{ "bearerAuth": {} }},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="address_name", type="string", example="Casa"),
     *             @OA\Property(property="address", type="string", example="Calle Principal"),
     *             @OA\Property(property="external_number", type="integer", example=123),
     *             @OA\Property(property="internal_number", type="integer", example=456),
     *             @OA\Property(property="neighborhood", type="string", example="Centro"),
     *             @OA\Property(property="references", type="string", example="Frente al parque"),
     *             @OA\Property(property="state", type="string", example="Jalisco"),
     *             @OA\Property(property="city", type="string", example="Guadalajara"),
     *             @OA\Property(property="postal_code", type="string", example="44100"),
     *             @OA\Property(property="phone", type="string", example="3312345678"),
     *             @OA\Property(property="delivery_person", type="string", example="Juan Pérez"),
     *             @OA\Property(property="is_default", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dirección actualizada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="address", type="object")
     *         )
     *     )
     * )
     */

    public function update(Request $request, $id)
    {
        $user = auth()->user();

        $address = DB::table('delivery_addresses')
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$address) {
            return response()->json(['error' => 'Dirección no encontrada'], 404);
        }

        $validator = Validator::make($request->all(), [
            'address_name' => 'sometimes|nullable|string|max:255',
            'address' => 'sometimes|string|max:255',
            'external_number' => 'sometimes|integer',
            'internal_number' => 'sometimes|integer',
            'neighborhood' => 'sometimes|string|max:255',
            'references' => 'sometimes|string|max:255',
            'state' => 'sometimes|string|max:50',
            'city' => 'sometimes|string|max:50',
            'postal_code' => 'sometimes|string|max:10',
            'phone' => 'sometimes|string|max:20',
            'delivery_person' => 'sometimes|string|max:255',
            'is_default' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            $updateData = [];

            foreach (['address_name', 'address', 'number', 'neighborhood', 'references', 'state', 'city', 'postal_code', 'phone', 'delivery_person'] as $field) {
                if ($request->has($field)) {
                    $updateData[$field] = $request->$field;
                }
            }

            if ($request->has('is_default') && $request->is_default) {
                DB::table('delivery_addresses')
                    ->where('user_id', $user->id)
                    ->update(['is_default' => false]);
            }
            if ($request->has('external_number')) {
                $updateData['external_number'] = $request->external_number;
            }
            if ($request->has('internal_number')) {
                $updateData['internal_number'] = $request->internal_number;
            }

            if (!empty($updateData)) {
                if ($request->has('is_default')) {
                    $updateData['is_default'] = $request->is_default;
                }

                DB::table('delivery_addresses')
                    ->where('id', $id)
                    ->update($updateData);
            }

            DB::commit();

            $updatedAddress = DB::table('delivery_addresses')
                ->where('id', $id)
                ->first();

            return response()->json([
                'message' => 'Dirección actualizada exitosamente',
                'address' => $updatedAddress
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al actualizar la dirección',
                'message' => $e->getMessage()
            ], 500);
        }
    }

}
