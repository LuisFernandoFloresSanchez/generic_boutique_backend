<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


/**
 * @OA\Schema(
 *     schema="Order",
 *     type="array",
 *     @OA\Items(
 *         @OA\Property(property="id", type="integer", example=1),
 *         @OA\Property(property="user_id", type="integer", example=2),
 *         @OA\Property(property="order_date", type="string", format="date-time", example="2024-08-16T10:45:00Z"),
 *         @OA\Property(property="shipping_address", type="string", example="123 Main St"),
 *         @OA\Property(property="payment_method", type="string", example="Credit Card"),
 *         @OA\Property(property="total", type="number", format="float", example=1500.50),
 *         @OA\Property(property="status", type="string", example="Completed"),
 *         @OA\Property(property="tracking_number", type="string", example="1234567890"),
 *         @OA\Property(property="tracking_name", type="string", example="DHL"),
 *         @OA\Property(property="created_at", type="string", format="date-time", example="2024-08-16T10:45:00Z"),
 *         @OA\Property(property="updated_at", type="string", format="date-time", example="2024-08-16T12:00:00Z"),
 *         
 *         @OA\Property(property="order_products", type="array", @OA\Items(
 *             @OA\Property(property="product_id", type="integer", example=1),
 *             @OA\Property(property="product_name", type="string", example="Blusa"),
 *             
 *             @OA\Property(property="colors", type="array", @OA\Items(
 *                 @OA\Property(property="color", type="string", example="#e34726"),
 *                 
 *                 @OA\Property(property="sizes", type="array", @OA\Items(
 *                     @OA\Property(property="sizeProductId", type="integer", example=1),
 *                     @OA\Property(property="size_name", type="string", example="S"),
 *                     @OA\Property(property="price", type="number", format="float", example="200.00"),
 *                     @OA\Property(property="quantity", type="integer", example=2),
 *                     @OA\Property(property="subtotal", type="number", format="float", example="400.00")
 *                 )),
 *                 
 *                 @OA\Property(property="images", type="array", @OA\Items(
 *                     @OA\Property(type="string", example="http://127.0.0.1:8000/storage/images/products/1_img1_e34726.png")
 *                 ))
 *             ))
 *         ))
 *     )
 * )
 */


class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shipping_address', 
        'payment_method',
        'total',
        'status',
        'tracking_number', 
        'tracking_name',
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

    // Relación uno a muchos con OrderProduct
    public function orderProducts()
    {
        return $this->hasMany(OrderProduct::class);
    }
}
