<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;

/**
 * @OA\Tag(
 *     name="Reviews",
 *     description="Endpoints para gestionar reviews de productos"
 * )
 */
class ReviewController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/reviews",
     *     tags={"Reviews"},
     *     summary="Listar todas las reviews",
     *     description="Obtiene una lista de todas las reviews con información básica del usuario.",
     *     @OA\Response(
     *         response=200,
     *         description="Lista de reviews",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Review"))
     *     )
     * )
     */
    public function index()
    {
        $reviews = Review::select('reviews.*', 'users.name as user_name')
            ->join('users', 'reviews.user_id', '=', 'users.id')
            ->get();

        // Agregar la URL de la imagen para cada review
        $reviews->each(function ($review) {
            $imageUrl = null;
            if (File::exists(public_path("storage/images/users/{$review->user_id}_profile.png"))) {
                $imageUrl = url("storage/images/users/{$review->user_id}_profile.png");
            }
            $review->user_image_url = $imageUrl;
        });

        return response()->json($reviews);
    }

    /**
     * @OA\Post(
     *     path="/api/reviews",
     *     tags={"Reviews"},
     *     summary="Crear una nueva review",
     *     description="Crea una nueva review para un producto.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"product_id","user_id","comment","qualification"},
     *             @OA\Property(property="product_id", type="integer", example=1),
     *             @OA\Property(property="user_id", type="integer", example=2),
     *             @OA\Property(property="comment", type="string", example="Muy buen producto!"),
     *             @OA\Property(property="qualification", type="integer", example=5, minimum=1, maximum=5)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Review creada",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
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
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'user_id' => 'required|exists:users,id',
            'comment' => 'required|string',
            'qualification' => 'required|integer|min:1|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $review = Review::create($validator->validated());
        return response()->json($review, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Obtener una review por ID",
     *     description="Obtiene los detalles de una review específica.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la review",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review encontrada",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Review no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Review not found")
     *         )
     *     )
     * )
     */
    public function show($id)
    {
        $review = Review::with(['product', 'user'])->find($id);
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }
        return response()->json($review);
    }

    /**
     * @OA\Put(
     *     path="/api/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Actualizar una review",
     *     description="Actualiza los datos de una review existente.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la review",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="comment", type="string", example="Actualización del comentario"),
     *             @OA\Property(property="qualification", type="integer", example=4, minimum=1, maximum=5)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review actualizada",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Review no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Review not found")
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
    public function update(Request $request, $id)
    {
        $review = Review::find($id);
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'comment' => 'sometimes|required|string',
            'qualification' => 'sometimes|required|integer|min:1|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $review->update($validator->validated());
        return response()->json($review);
    }

    /**
     * @OA\Delete(
     *     path="/api/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Eliminar una review",
     *     description="Elimina una review existente.",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID de la review",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review eliminada",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Review deleted")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Review no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Review not found")
     *         )
     *     )
     * )
     */
    public function destroy($id)
    {
        $review = Review::find($id);
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }
        $review->delete();
        return response()->json(['message' => 'Review deleted']);
    }

    /**
     * @OA\Get(
     *     path="/api/public/products/{product_id}/reviews",
     *     tags={"Reviews"},
     *     summary="Obtener todas las reviews de un producto",
     *     description="Obtiene todas las reviews asociadas a un producto específico.",
     *     @OA\Parameter(
     *         name="product_id",
     *         in="path",
     *         required=true,
     *         description="ID del producto",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de reviews del producto",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Review"))
     *     )
     * )
     */
    public function getByProduct($product_id)
    {
        $reviews = Review::select('reviews.*', 'users.name as user_name')
            ->join('users', 'reviews.user_id', '=', 'users.id')
            ->where('reviews.product_id', $product_id)
            ->get();

        // Agregar la URL de la imagen para cada review
        $reviews->each(function ($review) {
            $imageUrl = null;
            if (File::exists(public_path("storage/images/users/{$review->user_id}_profile.png"))) {
                $imageUrl = url("storage/images/users/{$review->user_id}_profile.png");
            }
            $review->user_image_url = $imageUrl;
        });

        return response()->json($reviews);
    }

    /**
     * @OA\Get(
     *     path="/api/products/{product_id}/my-review",
     *     tags={"Reviews"},
     *     summary="Obtener el review de un producto por el usuario autenticado",
     *     description="Obtiene el review que el usuario autenticado hizo sobre un producto.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="product_id",
     *         in="path",
     *         required=true,
     *         description="ID del producto",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review del usuario para el producto",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Review no encontrada",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Review not found")
     *         )
     *     )
     * )
     */
    public function getMyReview($product_id)
    {
        $user_id = auth()->id();
        $review = Review::with(['product', 'user'])
            ->where('product_id', $product_id)
            ->where('user_id', $user_id)
            ->first();
        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }
        return response()->json($review);
    }
} 