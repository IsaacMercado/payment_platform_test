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

    protected static bool $indexesEnsured = false;

    protected static function booted(): void
    {
        parent::booted();
        static::ensureIndexes();
    }

    protected static function ensureIndexes(): void
    {
        if (static::$indexesEnsured) {
            return;
        }

        static::raw(function ($collection) {
            $collection->createIndex([
                'document' => 1,
            ], ['unique' => true, 'name' => 'clients_document_unique']);

            $collection->createIndex([
                'email' => 1,
            ], ['unique' => true, 'name' => 'clients_email_unique']);

            $collection->createIndex([
                'phone' => 1,
            ], ['name' => 'clients_phone_idx']);
        });

        static::$indexesEnsured = true;
    }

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
