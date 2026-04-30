<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;


/**
 * @OA\Tag(
 *     name="Usuarios",
 *     description="Endpoints de usuarios"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */
class UserController extends Controller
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
     * @OA\Post(
     *     path="/api/register",
     *     operationId="registerUser",
     *     tags={"Usuarios"},
     *     summary="Registrar un nuevo usuario",
     *     description="Registrar un nuevo usuario y devolver la información del usuario.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","role"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="johndoe@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="role", type="string", example="asistente", enum={"admin", "asistente", "gerente", "cliente"})
     *         ),
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Usuario creado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Usuario creado exitosamente"),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="johndoe@example.com"),
     *                 @OA\Property(property="role", type="string", example="asistente"),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2024-08-08T00:00:00.000000Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2024-08-08T00:00:00.000000Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Entrada inválida",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Datos de entrada inválidos"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Ocurrió un error inesperado. Intente de nuevo más tarde.")
     *         )
     *     )
     * )
     * @OA\Get(
     *     path="/api/users/{id}",
     *     operationId="getUserById",
     *     tags={"Usuarios"},
     *     summary="Obtener un usuario específico por ID",
     *     description="Devuelve los detalles del usuario para el ID especificado.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer"),
     *         description="ID del usuario"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Usuario recuperado con éxito",
     *         @OA\JsonContent(
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", example="johndoe@example.com"),
     *             @OA\Property(property="role", type="string", example="asistente"),
     *             @OA\Property(property="created_at", type="string", format="date-time", example="2024-08-08T00:00:00.000000Z"),
     *             @OA\Property(property="updated_at", type="string", format="date-time", example="2024-08-08T00:00:00.000000Z")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Usuario no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Usuario no encontrado")
     *         )
     *     )
     * )
     * @OA\Get(
     *     path="/api/users",
     *     summary="Obtener una lista de usuarios",
     *     description="Recupera una lista de usuarios con filtros opcionales por nombre, correo electrónico, rol, y fecha de creación. Soporta ordenamiento y paginación.",
     *     operationId="getUsers",
     *     tags={"Usuarios"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Filtra los usuarios por nombre",
     *         required=false,
     *         @OA\Schema(
     *             type="string"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="email",
     *         in="query",
     *         description="Filtra los usuarios por correo electrónico",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *             format="email"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="role",
     *         in="query",
     *         description="Filtra los usuarios por rol (admin, asistente, gerente, cliente).",
     *         required=false,
     *         @OA\Schema(type="string", enum={"admin", "asistente", "gerente", "cliente"})
     *     ),
     *     @OA\Parameter(
     *         name="created_from",
     *         in="query",
     *         description="Filtra los usuarios creados en o después de esta fecha (formato: YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *             format="date",
     *             pattern="^\d{4}-\d{2}-\d{2}$",
     *             example="2024-01-01"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="created_to",
     *         in="query",
     *         description="Filtra los usuarios creados en o antes de esta fecha (formato: YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *             format="date",
     *             pattern="^\d{4}-\d{2}-\d{2}$",
     *             example="2024-12-31"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Ordena los resultados por uno de los siguientes campos: name, email, role, created_at",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *             enum={"name", "email", "role", "created_at"}
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="Orden de clasificación: asc para ascendente, desc para descendente",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *             enum={"asc", "desc"}
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Número de la página a obtener",
     *         required=false,
     *         @OA\Schema(
     *             type="integer",
     *             format="int32",
     *             minimum=1,
     *             default=1
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Cantidad de registros por página",
     *         required=false,
     *         @OA\Schema(
     *             type="integer",
     *             format="int32",
     *             minimum=1,
     *             default=15
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Recuperación exitosa de usuarios",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="total_pages", type="integer", example=3),
     *             @OA\Property(property="per_page", type="integer", example=10),
     *             @OA\Property(property="total_count", type="integer", example=25),
     *             @OA\Property(
     *                 property="users",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Juan Pérez"),
     *                     @OA\Property(property="email", type="string", format="email", example="juan.perez@ejemplo.com"),
     *                     @OA\Property(property="role", type="string", example="admin"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2024-07-01T10:00:00Z")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Parámetros de consulta inválidos",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Parámetros de consulta inválidos. Verifica los filtros y parámetros de paginación."),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 example={"created_from": {"El created_from no coincide con el formato Y-m-d."}}
     *             )
     *         )
     *     )
     * )
     * @OA\Put(
     *     path="/api/users/{id}/deactivate",
     *     summary="Desactivar un usuario",
     *     description="Desactiva un usuario cambiando el parámetro status a 0",
     *     operationId="deactivateUser",
     *     tags={"Usuarios"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID del usuario a desactivar",
     *         required=true,
     *         @OA\Schema(
     *             type="integer",
     *             format="int64"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Usuario desactivado exitosamente"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Usuario no encontrado"
     *     ),
     *     security={
     *         {"bearerAuth": {}}
     *     }
     * )
     * @OA\Put(
     *     path="/api/users/{id}",
     *     summary="Actualizar un usuario",
     *     description="Actualiza los atributos de un usuario",
     *     operationId="updateUser",
     *     tags={"Usuarios"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID del usuario a actualizar",
     *         required=true,
     *         @OA\Schema(
     *             type="integer",
     *             format="int64"
     *         )
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="role", type="string", example="admin", enum={"admin", "gerente", "cliente", "asistente"}),
     *             @OA\Property(property="status", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Usuario actualizado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User updated successfully"),
     *             @OA\Property(
     *                 property="user",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", format="int64", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *                 @OA\Property(property="role", type="string", example="admin"),
     *                 @OA\Property(property="status", type="boolean", example=true),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2023-06-10T12:00:00Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2023-06-10T12:00:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Datos de solicitud inválidos",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Datos de solicitud inválidos"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Usuario no encontrado",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Usuario no encontrado")
     *         )
     *     )
     * )
     */
    public function __construct()
    {
        $this->middleware('auth:api')->except('register');
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'email' => 'required|string|email|max:50|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:admin,asistente,gerente,cliente'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos de entrada inválidos',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => $request->role,
            ]);

            return response()->json([
                'message' => 'Usuario creado exitosamente',
                'user' => $user
            ], 201);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Error al crear el usuario. Intente de nuevo más tarde.'
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al crear el usuario. Intente de nuevo más tarde.'
            ], 500);
        }
    }

    public function show($id)
    {
        // Attempt to find the user by ID
        $user = User::find($id);

        // If the user does not exist, return a 404 response
        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        // Return the user's details if found
        return response()->json($user, 200);
    }
    public function index(Request $request)
    {
        $validationSomeTimes = 'sometimes|string';

        // Validate the request parameters
        $validator = Validator::make($request->all(), [
            'name' => $validationSomeTimes,
            'email' => $validationSomeTimes,
            'role' => 'sometimes|string|in:admin,cliente,gerente,asistente',
            'created_from' => 'sometimes|date_format:Y-m-d',
            'created_to' => 'sometimes|date_format:Y-m-d',
            'sort_by' => 'sometimes|string|in:name,email,role,created_at',
            'order' => 'sometimes|string|in:asc,desc',
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1',
        ]);

        // If validation fails, return an error response with the validation errors
        if ($validator->fails()) {
            return response()->json(['message' => 'Invalid query parameters. Check the filters and pagination parameters.', 'errors' => $validator->errors()], 400);
        }

        // Start building the query
        $query = User::query();

        // Apply the name filter if present
        if ($request->has('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        // Apply the email filter if present
        if ($request->has('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        // Apply the role filter if present
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Apply the created_from filter if present
        if ($request->has('created_from')) {
            $query->whereDate('created_at', '>=', $request->created_from);
        }

        // Apply the created_to filter if present
        if ($request->has('created_to')) {
            $query->whereDate('created_at', '<=', $request->created_to);
        }

        // Apply sorting if sort_by parameter is present
        if ($request->has('sort_by')) {
            $sortBy = $request->sort_by;
            $order = $request->get('order', 'asc'); // Default to ascending order if not specified
            $query->orderBy($sortBy, $order);
        }

        // Get the number of items per page, default to 15 if not specified
        $perPage = $request->get('per_page', 15);

        // Paginate the results
        $users = $query->paginate($perPage);

        // Return the paginated response
        return response()->json([
            'current_page' => $users->currentPage(),
            'total_pages' => $users->lastPage(),
            'per_page' => $users->perPage(),
            'total_count' => $users->total(),
            'users' => $users->items()
        ], 200);
    }

    public function deactivate($id)
    {
        // Find the user by their ID
        $user = User::find($id);

        // If the user is not found, return a 404 error response
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Update the user's status to 0 (deactivated)
        $user->status = 0;
        $user->save();

        // Return a success response indicating that the user was deactivated successfully
        return response()->json(['message' => 'User deactivated successfully'], 200);
    }

    public function update(Request $request, $id)
    {
        // Find the user by their ID
        $user = User::find($id);

        // If the user is not found, return a 404 error response
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Validate the request data
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string',
            'email' => 'nullable|string|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'nullable|string|in:admin,gerente,cliente,asistente',
            'status' => 'nullable|boolean',
        ]);

        // If validation fails, return a 400 error response with the validation errors
        if ($validator->fails()) {
            return response()->json(['message' => 'Invalid request data', 'errors' => $validator->errors()], 400);
        }

        // Update the user's attributes based on the request data
        if ($request->has('name')) {
            $user->name = $request->name;
        }

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->has('password')) {
            $user->password = $request->password;
        }

        if ($request->has('role')) {
            $user->role = $request->role;
        }

        if ($request->has('status')) {
            $user->status = $request->status;
        }

        // Save the updated user record
        $user->save();

        // Return a success response with the updated user data
        return response()->json(['message' => 'User updated successfully', 'user' => $user], 200);
    }

    /**
     * @OA\Put(
     *     path="/api/users/profile",
     *     tags={"Usuarios"},
     *     summary="Actualizar perfil del usuario",
     *     description="Permite al usuario actualizar su información personal y foto de perfil. Todos los campos son opcionales.",
     *     security={{ "bearerAuth": {} }},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", example="john@example.com"),
     *             @OA\Property(property="phone", type="string", example="1234567890"),
     *             @OA\Property(
     *                 property="image",
     *                 type="string",
     *                 format="byte",
     *                 description="Imagen de perfil en base64",
     *                 example="iVBORw0KGgoAAAANSUhEUgAA..."
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Perfil actualizado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(
     *                 property="user",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="email", type="string"),
     *                 @OA\Property(property="phone", type="string"),
     *                 @OA\Property(property="image_url", type="string")
     *             )
     *         )
     *     )
     * )
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'sometimes|nullable|string|max:20',
            'image' => 'sometimes|nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        DB::beginTransaction();

        try {
            $updateData = [];

            if ($request->has('name')) {
                $updateData['name'] = $request->name;
            }
            if ($request->has('email')) {
                $updateData['email'] = $request->email;
            }
            if ($request->has('phone')) {
                $updateData['phone'] = $request->phone;
            }

            if (!empty($updateData)) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update($updateData);
            }

            if ($request->has('image')) {
                $existingImage = public_path("storage/images/users/{$user->id}_profile.png");
                if (File::exists($existingImage)) {
                    File::delete($existingImage);
                }

                $imageData = $request->image;
                
                // Validar tamaño de la imagen
                if (!$this->validateBase64ImageSize($imageData, 20)) {
                    throw new \Exception("La imagen excede el tamaño máximo permitido de 20MB.");
                }

                if (strpos($imageData, 'data:image/') === false) {
                    $imageData = 'data:image/png;base64,' . $imageData;
                }

                $imageParts = explode(',', $imageData);
                if (count($imageParts) < 2) {
                    throw new \Exception("La imagen base64 está mal formada.");
                }

                $imageData = $imageParts[1];
                $imageName = "{$user->id}_profile.png";
                $imagePath = public_path("storage/images/users/{$imageName}");

                file_put_contents($imagePath, base64_decode($imageData));
            }

            DB::commit();

            // Get updated user data
            $updatedUser = DB::table('users')->where('id', $user->id)->first();

            $imageUrl = null;
            if (File::exists(public_path("storage/images/users/{$user->id}_profile.png"))) {
                $imageUrl = url("storage/images/users/{$user->id}_profile.png");
            }

            return response()->json([
                'message' => 'Perfil actualizado exitosamente',
                'user' => [
                    'id' => $updatedUser->id,
                    'name' => $updatedUser->name,
                    'email' => $updatedUser->email,
                    'phone' => $updatedUser->phone,
                    'image_url' => $imageUrl
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Error al actualizar el perfil',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/users/profile",
     *     tags={"Usuarios"},
     *     summary="Obtener perfil del usuario con sus direcciones",
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="Información del usuario",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="user",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="email", type="string"),
     *                 @OA\Property(property="phone", type="string"),
     *                 @OA\Property(property="image_url", type="string"),
     *                 @OA\Property(
     *                     property="delivery_addresses",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="address_name", type="string"),
     *                         @OA\Property(property="address", type="string"),
     *                         @OA\Property(property="number", type="integer"),
     *                         @OA\Property(property="neighborhood", type="string"),
     *                         @OA\Property(property="references", type="string"),
     *                         @OA\Property(property="state", type="string"),
     *                         @OA\Property(property="city", type="string"),
     *                         @OA\Property(property="postal_code", type="string"),
     *                         @OA\Property(property="is_default", type="boolean")
     *                     )
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function getProfile()
    {
        $user = auth()->user();

        $imageUrl = null;
        if (File::exists(public_path("storage/images/users/{$user->id}_profile.png"))) {
            $imageUrl = url("storage/images/users/{$user->id}_profile.png");
        }

        $addresses = DB::table('delivery_addresses')
            ->where('user_id', $user->id)
            ->where('status', 1)
            ->get();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'image_url' => $imageUrl,
                'delivery_addresses' => $addresses
            ]
        ]);
    }


}
