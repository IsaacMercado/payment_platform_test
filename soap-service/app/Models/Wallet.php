<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'wallets';

    protected $fillable = [
        'client_id',
        'balance',
        'currency',
        'status',
        'version',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'version' => 'integer',
    ];

    protected $attributes = [
        'balance' => 0.00,
        'currency' => 'USD',
        'status' => 'active',
        'version' => 0,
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
                'client_id' => 1,
            ], ['unique' => true, 'name' => 'wallets_client_unique']);

            $collection->createIndex([
                'status' => 1,
            ], ['name' => 'wallets_status_idx']);

            $collection->createIndex([
                'updated_at' => -1,
            ], ['name' => 'wallets_updated_at_idx']);
        });

        static::$indexesEnsured = true;
    }

    // Relación: Una billetera pertenece a un cliente
    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    // Agregar fondos con optimistic locking
    public function addFunds(float $amount): bool
    {
        $currentVersion = $this->version;

        $updated = static::where('_id', $this->_id)
            ->where('version', $currentVersion)
            ->update([
                'balance' => $this->balance + $amount,
                'version' => $currentVersion + 1,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw new \Exception('Conflicto de concurrencia - reintentar operación');
        }

        $this->refresh();
        return true;
    }

    // Descontar fondos con optimistic locking
    public function deductFunds(float $amount): bool
    {
        if ($this->balance < $amount) {
            throw new \Exception('Saldo insuficiente');
        }

        $currentVersion = $this->version;

        $updated = static::where('_id', $this->_id)
            ->where('version', $currentVersion)
            ->where('balance', '>=', $amount)
            ->update([
                'balance' => $this->balance - $amount,
                'version' => $currentVersion + 1,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw new \Exception('Saldo insuficiente o conflicto de concurrencia');
        }

        $this->refresh();
        return true;
    }

    // Verificar saldo suficiente
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }
}
