<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    protected $table = 'wish_list';
    use HasFactory;
    protected $fillable = [
        'product_id',
        'user_id',
        'status',
        'created_at',
        'updated_at'
    ];
}
