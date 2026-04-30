<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Category",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Nombre de la Categoria"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-08-15T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-08-15T12:00:00Z"),
 *     @OA\Property(
 *         property="images",
 *         type="array",
 *         @OA\Items(type="string", format="uri", example="http://example.com/storage/images/categories/1_img1.png")
 *     ),
 * )
 */
class Category extends Model
{
    use HasFactory;

    // La tabla asociada con el modelo.
    protected $table = 'categories';

    // Los atributos que son asignables en masa.
    protected $fillable = ['name', 'status'];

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

    public function products()
    {
        return $this->belongsToMany(Product::class, 'category_products', 'category_id', 'product_id')
                    ->withTimestamps();
    }
}
