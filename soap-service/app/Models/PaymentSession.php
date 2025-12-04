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
        'amount' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'purchase_details' => 'array',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
    ];

    protected $attributes = [
        'currency' => 'COP',
        'status' => self::STATUS_PENDING,
        'attempts' => 0,
        'max_attempts' => 3,
    ];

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
