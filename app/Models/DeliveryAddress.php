<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryAddress extends Model
{
    protected $fillable = [
        'user_id',
        'address_name',
        'address',
        'number',
        'neighborhood',
        'references',
        'state',
        'city',
        'postal_code',
        'is_default',
        'status'
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'status' => 'boolean',
        'number' => 'integer'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
