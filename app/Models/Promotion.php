<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


/**
 * @OA\Schema(
 *     schema="Promotion",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="venta de invierno"),
 *     @OA\Property(property="type", type="string", example="%"),
 *     @OA\Property(property="description", type="string", example="20% discount on all winter clothing."),
 *     @OA\Property(property="start_date", type="string", format="date", example="2024-12-01"),
 *     @OA\Property(property="end_date", type="string", format="date", example="2025-01-31"),
 *     @OA\Property(property="discount", type="number", format="decimal", example=20.00),
 *     @OA\Property(property="status", type="boolean", example=1),
 *     @OA\Property(property="created_by", type="string", example="admin"),
 *     @OA\Property(property="updated_by", type="string", example="admin"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-08-28T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-08-28T12:00:00Z"),
 * )
 */
class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'description', 
        'type', 
        'start_date', 
        'end_date', 
        'discount', 
        'status', 
        'created_by',
        'updated_by',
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
        return $this->belongsToMany(Product::class, 'product_promotions', 'promotion_id', 'size_product_id');
    }
}
