<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoryProduct extends Model
{
    use HasFactory;

    // Define la tabla asociada si no es la pluralización por defecto del modelo
    protected $table = 'category_products';

    // Define los campos que se pueden asignar masivamente
    protected $fillable = [
        'product_id',
        'category_id',
    ];

    // Relación con el modelo Product
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Relación con el modelo Category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    
}
