<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\VerificationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Str;
use Google_Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * @OA\Tag(
 *     name="Autenticación",
 *     description="APIs de autorización y sesiones de usuario"
 * )
 */
class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/login",
     *     tags={"Autenticación"},
     *     summary="Autentica a un usuario y genera el token correspondiente",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Inicio de sesión exitoso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="token", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."),
     *             @OA\Property(property="role", type="string", example="cliente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Credenciales incorrectas",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Credenciales incorrectas")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error al crear el token",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No se pudo crear el token")
     *         )
     *     )
     * )
     */
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->status == 1 && $user->role !== 'cliente' && Auth::guard('api')->attempt($credentials)) {
            try {
                if (!$token = JWTAuth::attempt($credentials)) {
                    return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
                }

                return response()->json([
                    'success' => true,
                    'token' => $token,
                    'role' => $user->role
                ]);
            } catch (JWTException $e) {
                return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
            }
        }

        return response()->json(['success' => false, 'message' => 'Credenciales incorrectas'], 401);
    }
    /**
     * @OA\Post(
     *     path="/api/client-login",
     *     tags={"Autenticación"},
     *     summary="Autentica a un cliente y genera el token correspondiente",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="client@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Inicio de sesión exitoso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="token", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."),
     *             @OA\Property(property="role", type="string", example="cliente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Credenciales incorrectas o usuario no autorizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Credenciales incorrectas o usuario no autorizado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error al crear el token",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No se pudo crear el token")
     *         )
     *     )
     * )
     */
    public function clientLogin(Request $request)
    {
        $credentials = $request->only('email', 'password');

        $user = User::where('email', $credentials['email'])->first();

        if ($user && $user->status == 1 && $user->role === 'cliente' && Auth::guard('api')->attempt($credentials)) {
            try {
                // Create a custom payload for client JWT
                $customClaims = ['user_type' => 'client'];
                if (!$token = JWTAuth::claims($customClaims)->fromUser($user)) {
                    return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
                }

                return response()->json([
                    'success' => true,
                    'token' => $token,
                    'role' => $user->role
                ]);
            } catch (JWTException $e) {
                return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
            }
        }

        return response()->json(['success' => false, 'message' => 'Credenciales incorrectas o usuario no autorizado'], 401);
    }
    /**
     * @OA\Post(
     *     path="/api/login-with-google",
     *     tags={"Autenticación"},
     *     summary="Autentica a un usuario con Google y genera el token correspondiente",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "name", "credential"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="credential", type="string", example="eyJhbGciOiJSUzI1NiIsImtpZCI6...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Inicio de sesión exitoso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="token", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error al crear el token",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No se pudo crear el token")
     *         )
     *     )
     * )
     */
    public function loginWithGoogle(Request $request)
    {
        $email = $request->input('email');
        $name = $request->input('name');
        $credential = $request->input('credential');

        $client = new Google_Client(['client_id' => '907727704123-8f4fta8nfn2qr91v61pdq75tfadbk7jj.apps.googleusercontent.com']);
        $payload = $client->verifyIdToken($credential);

        if (!$payload) {
            return response()->json(['success' => false, 'message' => 'Credencial de Google no válida'], 401);
        }
        $user = User::where('email', $email)->first();

        if ($user) {
            try {
                $customClaims = ['user_type' => 'client'];
                if (!$token = JWTAuth::claims($customClaims)->fromUser($user)) {
                    return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
                }
                return response()->json(['success' => true, 'token' => $token]);
            } catch (JWTException $e) {
                return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
            }
        } else {
            try {
                $randomPassword = Str::random(10);
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $randomPassword,
                    'role' => 'cliente',
                ]);

                if (!$token = JWTAuth::fromUser($user)) {
                    return response()->json(['success' => false, 'message' => 'No se pudo crear el token'], 500);
                }

                return response()->json(['success' => true, 'token' => $token]);
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => 'Error al crear el usuario. Intente de nuevo más tarde.'], 500);
            }
        }
    }

    /**
     * @OA\Post(
     *     path="/api/register-client",
     *     tags={"Autenticación"},
     *     summary="Registra un nuevo cliente",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password","name"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="name", type="string", example="John Doe")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Código de verificación enviado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Código de verificación enviado al correo"),
     *             @OA\Property(property="cacheKey", type="string", example="verification_1234567890abcdef")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Error en la solicitud",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="El correo ya está registrado")
     *         )
     *     )
     * )
     */
    public function registerClient(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'name' => 'required|string|max:255',
        ]);

        $verificationCode = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = 'verification_' . md5($request->email . $verificationCode);

        $data = [
            'email' => $request->email,
            'password' => $request->password,
            'name' => $request->name,
            'code' => $verificationCode
        ];

        Cache::put($cacheKey, json_encode($data), now()->addMinutes(value: 5));

        Mail::to($request->email)->send(new VerificationCode($verificationCode));

        return response()->json([
            'success' => true,
            'message' => 'Código de verificación enviado al correo',
            'cacheKey' => $cacheKey
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/verify-client",
     *     tags={"Autenticación"},
     *     summary="Verifica y registra un nuevo cliente",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"code"},
     *             @OA\Property(property="code", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cliente registrado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cliente registrado exitosamente"),
     *             @OA\Property(property="token", type="string", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Código inválido",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Código de verificación inválido")
     *         )
     *     )
     * )
     */
    public function verifyClient(Request $request)
    {
        $request->validate([
            'cacheKey' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        $cachedData = Cache::get($request->cacheKey);

        if (!$cachedData) {
            return response()->json([
                'success' => false,
                'message' => 'Código de verificación expirado'
            ], 400);
        }

        $data = json_decode($cachedData, true);

        if ($data['code'] !== $request->code) {
            return response()->json([
                'success' => false,
                'message' => 'Código de verificación inválido'
            ], 400);
        }

        $user = User::create([
            'email' => $data['email'],
            'password' => $data['password'],
            'name' => $data['name'],
            'role' => 'cliente',
        ]);

        $token = JWTAuth::fromUser($user);

        Cache::forget($request->cacheKey);

        return response()->json([
            'success' => true,
            'message' => 'Cliente registrado exitosamente',
            'token' => $token
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/users/update-password",
     *     tags={"Usuarios"},
     *     summary="Cambiar contraseña del usuario",
     *     security={{ "bearerAuth": {} }},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="current_password", type="string", example="currentPass123"),
     *             @OA\Property(property="new_password", type="string", example="newPass123"),
     *             @OA\Property(property="new_password_confirmation", type="string", example="newPass123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Contraseña actualizada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Contraseña actualizada exitosamente")
     *         )
     *     )
     * )
     */
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
            'new_password_confirmation' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['error' => 'La contraseña actual es incorrecta'], 400);
        }

        DB::table('users')
            ->where('id', $user->id)
            ->update([
                'password' => Hash::make($request->new_password)
            ]);

        return response()->json(['message' => 'Contraseña actualizada exitosamente']);
    }

}

