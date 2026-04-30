<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Size",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Nombre de la talla"),
 *     @OA\Property(property="description", type="string", example="Descripción de la talla"),
 *     @OA\Property(property="status", type="boolean", example="1"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-08-15T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-08-15T12:00:00Z"),
 * )
 */
class Size extends Model
{
    use HasFactory;

    protected $table = 'sizes';

    protected $fillable = [
        'name',
        'description',
        'status',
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


    public function products()
    {
        return $this->belongsToMany(Product::class, 'size_products', 'size_id', 'product_id')
            ->withPivot('color', 'price', 'stock')
            ->withTimestamps();
    }

    public function sizeProducts()
    {
        return $this->hasMany(SizeProduct::class);
    }
}
