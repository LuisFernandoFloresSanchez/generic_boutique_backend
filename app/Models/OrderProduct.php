<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="OrderProduct",
 *     type="object",
 *     description="Detalle de un producto en un pedido",
 *     @OA\Property(property="product_id", type="integer", example=1001, description="ID del producto"),
 *     @OA\Property(property="product_name", type="string", example="Widget", description="Nombre del producto"),
 *     @OA\Property(property="product_brand", type="string", example="BrandX", description="Marca del producto"),
 *     @OA\Property(property="quantity", type="integer", example=2, description="Cantidad del producto en el pedido"),
 *     @OA\Property(property="subtotal", type="number", format="float", example=199.98, description="Subtotal del producto")
 * )
 */

class OrderProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'quantity',
        'subtotal',
        'status',
        'size_product_id',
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

    // Relación con Order (muchos a uno)
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Relación con Product (muchos a uno)
    public function product()
    {
        return $this->belongsTo(Product::class, 'size_product_id'); // Asegúrate de que el campo es correcto
    }
}
