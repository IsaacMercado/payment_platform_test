<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'clients';

    protected $fillable = [
        'document',
        'name',
        'email',
        'phone',
        'status',
        'metadata',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected $attributes = [
        'status' => 'active',
    ];

    // Relación: Un cliente tiene una billetera
    public function wallet()
    {
        return $this->hasOne(Wallet::class, 'client_id');
    }

    // Helper: Buscar cliente por documento y teléfono
    public static function findByDocumentAndPhone(string $document, string $phone)
    {
        return static::where('document', $document)
            ->where('phone', $phone)
            ->first();
    }
}
