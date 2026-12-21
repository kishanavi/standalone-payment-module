<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'source_app',
        'gateway',
        'payment_method',
        'amount',
        'currency',
        'status',
        'gateway_transaction_id',
        'return_url',
        'mode',
    ];
}
