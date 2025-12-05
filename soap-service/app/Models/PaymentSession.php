<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentSession extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'payment_sessions';

    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_EXPIRED = 'expired';
    const STATUS_FAILED = 'failed';

    protected $fillable = [
        'session_id',
        'wallet_id',
        'client_id',
        'amount',
        'currency',
        'token_hash',
        'status',
        'attempts',
        'max_attempts',
        'purchase_details',
        'expires_at',
        'confirmed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'purchase_details' => 'array',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
    ];

    protected $attributes = [
        'currency' => 'USD',
        'status' => self::STATUS_PENDING,
        'attempts' => 0,
        'max_attempts' => 3,
    ];

    protected static bool $indexesEnsured = false;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($session) {
            // Generar session_id único
            if (!isset($session->session_id)) {
                $session->session_id = 'SES-' . date('Ymd') . '-' . strtoupper(Str::random(9));
            }

            // Expiración por defecto: 30 minutos
            if (!isset($session->expires_at)) {
                $session->expires_at = now()->addMinutes(30);
            }
        });

        static::ensureIndexes();
    }

    protected static function ensureIndexes(): void
    {
        if (static::$indexesEnsured) {
            return;
        }

        static::raw(function ($collection) {
            $collection->createIndex([
                'session_id' => 1,
            ], ['unique' => true, 'name' => 'payment_sessions_session_unique']);

            $collection->createIndex([
                'client_id' => 1,
                'status' => 1,
            ], ['name' => 'payment_sessions_client_status_idx']);

            $collection->createIndex([
                'expires_at' => 1,
            ], ['name' => 'payment_sessions_expire_idx', 'expireAfterSeconds' => 0]);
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

    // Generar token de 6 dígitos
    public static function generateToken(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    // Hashear token
    public static function hashToken(string $token): string
    {
        return password_hash($token, PASSWORD_BCRYPT);
    }

    // Verificar token
    public function verifyToken(string $token): bool
    {
        return password_verify($token, $this->token_hash);
    }

    // Incrementar intentos
    public function incrementAttempts(): bool
    {
        $this->attempts++;
        
        if ($this->attempts >= $this->max_attempts) {
            $this->status = self::STATUS_FAILED;
        }
        
        return $this->save();
    }

    // Marcar como confirmado
    public function markAsConfirmed(): bool
    {
        $this->status = self::STATUS_CONFIRMED;
        $this->confirmed_at = now();
        return $this->save();
    }

    // Verificar si está expirado
    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }

    // Verificar si es válido
    public function isValid(): bool
    {
        return $this->status === self::STATUS_PENDING && !$this->isExpired();
    }

    // Buscar por session_id
    public static function findBySessionId(string $sessionId)
    {
        return static::where('session_id', $sessionId)->first();
    }
}
