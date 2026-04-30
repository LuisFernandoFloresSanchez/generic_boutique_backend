<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BankAccountController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/bank-accounts",
     *     tags={"Cuentas Bancarias"},
     *     summary="Listar cuentas bancarias activas",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de cuentas bancarias",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="bank_name", type="string"),
     *                 @OA\Property(property="account_holder", type="string"),
     *                 @OA\Property(property="account_number", type="string"),
     *                 @OA\Property(property="clabe", type="string"),
     *                 @OA\Property(property="card_number", type="string"),
     *                 @OA\Property(property="is_default", type="boolean"),
     *                 @OA\Property(property="status", type="boolean")
     *             )
     *         )
     *     )
     * )
     */
    public function index()
    {
        $bankAccounts = BankAccount::all();
        return response()->json($bankAccounts);
    }

    /**
     * @OA\Patch(
     *     path="/api/bank-accounts/{id}/toggle-status",
     *     tags={"Cuentas Bancarias"},
     *     summary="Activar/Desactivar cuenta bancaria",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Estado actualizado exitosamente"
     *     )
     * )
     */
    public function toggleStatus($id)
    {
        $bankAccount = BankAccount::findOrFail($id);
        $bankAccount->status = !$bankAccount->status;
        $bankAccount->save();

        return response()->json([
            'message' => 'Estado actualizado exitosamente',
            'status' => $bankAccount->status
        ]);
    }

    /**
     * @OA\Patch(
     *     path="/api/bank-accounts/{id}/set-default",
     *     tags={"Cuentas Bancarias"},
     *     summary="Establecer cuenta bancaria como predeterminada",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cuenta establecida como predeterminada"
     *     )
     * )
     */
    public function setDefault($id)
    {
        // Begin transaction
        DB::beginTransaction();

        try {
            // Set all accounts to non-default
            BankAccount::query()->update(['is_default' => false]);

            // Set the selected account as default
            $bankAccount = BankAccount::findOrFail($id);
            $bankAccount->is_default = true;
            $bankAccount->save();

            DB::commit();

            return response()->json([
                'message' => 'Cuenta establecida como predeterminada exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al establecer cuenta predeterminada',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/bank-accounts",
     *     tags={"Cuentas Bancarias"},
     *     summary="Agregar una nueva cuenta bancaria",
     *     description="Permite agregar una cuenta bancaria proporcionando la información necesaria.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"bank_name", "account_holder"},
     *             @OA\Property(property="bank_name", type="string", example="Banco XYZ"),
     *             @OA\Property(property="account_holder", type="string", example="John Doe"),
     *             @OA\Property(property="account_number", type="string", example="1234567890"),
     *             @OA\Property(property="clabe", type="string", example="012345678901234567"),
     *             @OA\Property(property="card_number", type="string", example="1111222233334444"),
     *             @OA\Property(property="is_default", type="boolean", example=false),
     *             @OA\Property(property="status", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Cuenta bancaria creada exitosamente",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="bank_name", type="string", example="Banco XYZ"),
     *             @OA\Property(property="account_holder", type="string", example="John Doe"),
     *             @OA\Property(property="account_number", type="string", example="1234567890"),
     *             @OA\Property(property="clabe", type="string", example="012345678901234567"),
     *             @OA\Property(property="card_number", type="string", example="1111222233334444"),
     *             @OA\Property(property="is_default", type="boolean", example=false),
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="created_at", type="string", example="2025-01-15T12:00:00Z"),
     *             @OA\Property(property="updated_at", type="string", example="2025-01-15T12:00:00Z")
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
     *             @OA\Property(property="error", type="string", example="Error al crear la cuenta bancaria.")
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bank_name' => 'required|string|max:100',
            'account_holder' => 'required|string|max:100',
            'account_number' => 'nullable|string|max:20',
            'clabe' => 'nullable|string|max:18',
            'card_number' => 'nullable|string|max:16',
            'is_default' => 'boolean',
        ]);

        $validator->after(function ($validator) use ($request) {
            // Verifica que al menos uno de los campos esté presente
            if (empty($request->account_number) && empty($request->clabe) && empty($request->card_number)) {
                $validator->errors()->add('account_info', 'Debes proporcionar al menos uno de los siguientes campos: account_number, clabe o card_number.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        // begin transaction in database
        DB::beginTransaction();

        try {
            $validated = $validator->validated();

            $bankAccount = BankAccount::create([
                'bank_name' => $validated['bank_name'],
                'account_holder' => $validated['account_holder'],
                'account_number' => $validated['account_number'] ?? null,
                'clabe' => $validated['clabe'] ?? null,
                'card_number' => $validated['card_number'] ?? null,
                'is_default' => $validated['is_default'] ?? false,
                'status' => true,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Cuenta bancaria creada exitosamente',
                'bankAccount' => $bankAccount,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al crear la cuenta bancaria',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
