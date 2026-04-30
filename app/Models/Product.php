<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Product",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Blusa"),
 *     @OA\Property(property="brand", type="string", example="H&M"),
 *     @OA\Property(property="status", type="integer", example=1),
 *     @OA\Property(property="created_by", type="string", example="Juan Pérez"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-09-12 02:12:28"),
 *     @OA\Property(property="updated_by", type="string", example="Ana Gómez"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-09-12 02:12:28"),
 *     @OA\Property(property="total_stock", type="string", example="135"),
 *     @OA\Property(
 *         property="categories",
 *         type="array",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="categoryProductId", type="integer", example=1),
 *             @OA\Property(property="category_id", type="integer", example=1),
 *             @OA\Property(property="category", type="string", example="Ropa de Mujer"),
 *             @OA\Property(property="created_at", type="string", format="date-time", example="2024-09-12 02:12:28"),
 *             @OA\Property(property="updated_at", type="string", format="date-time", example="2024-09-12 02:12:28")
 *         )
 *     ),
 *     @OA\Property(
 *         property="attributes",
 *         type="array",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="color", type="string", example="#e34726"),
 *             @OA\Property(property="colorName", type="string", example="Rojo"),
 *             @OA\Property(
 *                 property="images",
 *                 type="array",
 *                 @OA\Items(type="string", format="uri", example="http://example.com/storage/images/products/1_img1_e34726.jpg")
 *             ),
 *             @OA\Property(
 *                 property="sizes",
 *                 type="array",
 *                 @OA\Items(
 *                     type="object",
 *                     @OA\Property(property="sizeProductId", type="integer", example=1),
 *                     @OA\Property(property="size_id", type="integer", example=1),
 *                     @OA\Property(property="size", type="string", example="S"),
 *                     @OA\Property(property="description", type="string", example="description"),
 *                     @OA\Property(property="price", type="string", example="200.00"),
 *                     @OA\Property(property="stock", type="integer", example=20),
 *                     @OA\Property(property="created_at", type="string", format="date-time", example="2024-09-12 02:12:28"),
 *                     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-09-12 02:12:28")
 *                 )
 *             )
 *         )
 *     ) 
 * )
 */
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'brand',
        'status',
        'created_by',
    ];

    // Definir el formato de los atributos de fecha.
    protected $dates = ['created_at', 'updated_at'];

    // Accesor para created_at
    public function getCreatedAtAttribute($value)
    {
        return date('Y-m-d H:i:s', strtotime($value));
    }

    // Accesor para updated_at
    public function getUpdatedAtAttribute($value)
    {
        return date('Y-m-d H:i:s', strtotime($value));
    }

    public function categoryProducts()
    {
        return $this->hasMany(CategoryProduct::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_products', 'product_id', 'category_id')
            ->withTimestamps();
    }

    public function promotions()
    {
        return $this->belongsToMany(Promotion::class, 'product_promotions')
            ->withTimestamps(); // Esto asegura que se actualicen los campos created_at y updated_at
    }

    public function sizeProducts()
    {
        return $this->hasMany(SizeProduct::class);
    }

    // Modifica la relación sizes existente para incluir la información adicional
    public function sizes()
    {
        return $this->belongsToMany(Size::class, 'size_products', 'product_id', 'size_id')
            ->withPivot('description', 'color', 'colorName', 'price', 'stock')
            ->withTimestamps();
    }

    // Relación uno a muchos con OrderProduct
    public function orderProducts()
    {
        return $this->hasMany(OrderProduct::class);
    }
}
