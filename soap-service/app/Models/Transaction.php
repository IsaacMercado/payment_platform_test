<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'transactions';

    const TYPE_DEPOSIT = 'deposit';
    const TYPE_PURCHASE = 'purchase';
    
    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    protected $fillable = [
        'wallet_id',
        'client_id',
        'type',
        'amount',
        'currency',
        'status',
        'balance_before',
        'balance_after',
        'description',
        'metadata',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'completed_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected $attributes = [
        'currency' => 'USD',
        'status' => self::STATUS_PENDING,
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
                'wallet_id' => 1,
                'created_at' => -1,
            ], ['name' => 'transactions_wallet_created_idx']);

            $collection->createIndex([
                'client_id' => 1,
                'created_at' => -1,
            ], ['name' => 'transactions_client_created_idx']);

            $collection->createIndex([
                'type' => 1,
                'status' => 1,
            ], ['name' => 'transactions_type_status_idx']);
        });

        static::$indexesEnsured = true;
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function markAsCompleted(): bool
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = now();
        return $this->save();
    }

    public function markAsFailed(): bool
    {
        $this->status = self::STATUS_FAILED;
        return $this->save();
    }
}
