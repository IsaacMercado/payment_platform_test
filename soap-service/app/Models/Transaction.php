<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'transactions';

    protected $fillable = [
        'session_id',
        'token',
        'amount',
        'client_document',
        'status', // 'pending', 'confirmed', 'expired'
        'expires_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'expires_at' => 'datetime',
    ];
}
