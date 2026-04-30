<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\PasswordRecovery;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * @OA\Post(
 *     path="/api/password/recover",
 *     summary="Recuperar contraseña",
 *     description="Envía un código de verificación al correo electrónico del usuario para recuperar la contraseña",
 *     operationId="recoverPassword",
 *     tags={"Autenticación"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"email"},
 *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
 *         ),
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Código de verificación enviado exitosamente",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="Se ha enviado un código de verificación a su correo electrónico")
 *         )
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Usuario no encontrado o inactivo",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="El usuario no existe o está inactivo")
 *         )
 *     ),
 *     @OA\Response(
 *         response=422,
 *         description="Error de validación",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="The email field is required.")
 *         )
 *     )
 * )
 */
class PasswordRecoveryController extends Controller
{

    public function recoverPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->input('email');

        // Buscar el usuario por el correo electrónico
        $user = User::where('email', $email)->where('status', true)->first();

        if (!$user) {
            return response()->json(['message' => 'El usuario no existe o está inactivo'], 404);
        }

        // Generar un código de verificación único
        $verificationCode = Str::random(6);

        // Guardar el código de verificación en el usuario
        $user->verification_code = $verificationCode;
        $user->save();

        // Enviar el correo electrónico con el código de verificación
        Mail::to($email)->send(new PasswordRecovery($verificationCode));

        return response()->json(['message' => 'Se ha enviado un código de verificación a su correo electrónico']);
    }

    /**
     * @OA\Post(
     *     path="/api/password/validate-verification-code",
     *     summary="Validar código de verificación",
     *     description="Valida el código de verificación enviado por correo electrónico",
     *     operationId="validateVerificationCode",
     *     tags={"Autenticación"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "verification_code"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="verification_code", type="string", example="123456"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Código de verificación válido",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Código de verificación válido")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Código de verificación inválido",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Código de verificación inválido")
     *         )
     *     ),
     * )
     */
    public function validateVerificationCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'verification_code' => 'required|string',
        ]);

        $email = $request->input('email');
        $verificationCode = $request->input('verification_code');

        $user = User::where('email', $email)
            ->where('verification_code', $verificationCode)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Código de verificación inválido'], 400);
        }

        return response()->json(['message' => 'Código de verificación válido', 'verification_code' => $verificationCode]);
    }

    /**
     * @OA\Post(
     *     path="/api/password/change",
     *     summary="Cambiar contraseña",
     *     description="Cambia la contraseña del usuario utilizando el código de verificación",
     *     operationId="changePassword",
     *     tags={"Autenticación"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "verification_code", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="verification_code", type="string", example="123456"),
     *             @OA\Property(property="password", type="string", format="password", example="newpassword"),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Contraseña cambiada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Contraseña cambiada exitosamente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Código de verificación inválido",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Código de verificación inválido")
     *         )
     *     ),
     * )
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'verification_code' => 'required|string',
            'password' => 'required|string|min:8',
        ]);

        $email = $request->input('email');
        $verificationCode = $request->input('verification_code');
        $password = $request->input('password');

        $user = User::where('email', $email)
            ->where('verification_code', $verificationCode)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Código de verificación inválido'], 400);
        }

        $user->password = $password;
        $user->verification_code = null;
        $user->save();

        return response()->json(['message' => 'Contraseña cambiada exitosamente']);
    }
}
