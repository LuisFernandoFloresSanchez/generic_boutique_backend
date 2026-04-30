<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasFactory;
    protected $fillable = [
        'bank_name',
        'account_holder',
        'account_number',
        'clabe',
        'card_number',
        'is_default',
        'status',
        'created_by',
        'updated_by'
    ];

}
