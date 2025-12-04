<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transaction;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class WalletSoapService
{
    /**
     * Register a new client.
     *
     * @param string $document
     * @param string $name
     * @param string $email
     * @param string $cellphone
     * @return array
     */
    public function registerClient($document, $name, $email, $cellphone)
    {
        try {
            // Validate if user exists
            if (User::where('document', $document)->orWhere('email', $email)->exists()) {
                return $this->response(false, '01', 'El usuario ya existe con ese documento o email.');
            }

            $user = User::create([
                'document' => $document,
                'name' => $name,
                'email' => $email,
                'cellphone' => $cellphone,
                'balance' => 0.0,
                'password' => bcrypt('123456'), // Default password
            ]);

            return $this->response(true, '00', 'Cliente registrado exitosamente.', $user->toArray());
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $this->response(false, '500', 'Error interno del servidor: ' . $e->getMessage());
        }
    }

    /**
     * Recharge wallet balance.
     *
     * @param string $document
     * @param string $cellphone
     * @param float $value
     * @return array
     */
    public function rechargeWallet($document, $cellphone, $value)
    {
        try {
            $user = User::where('document', $document)->where('cellphone', $cellphone)->first();

            if (!$user) {
                return $this->response(false, '02', 'Cliente no encontrado o datos incorrectos.');
            }

            $user->balance += $value;
            $user->save();

            return $this->response(true, '00', 'Recarga exitosa.', ['new_balance' => $user->balance]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $this->response(false, '500', 'Error interno del servidor.');
        }
    }

    /**
     * Initiate a payment.
     *
     * @param string $document
     * @param float $amount
     * @return array
     */
    public function pay($document, $amount)
    {
        try {
            $user = User::where('document', $document)->first();

            if (!$user) {
                return $this->response(false, '02', 'Cliente no encontrado.');
            }

            if ($user->balance < $amount) {
                return $this->response(false, '03', 'Saldo insuficiente.');
            }

            // Generate Token and Session ID
            $token = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $sessionId = Str::uuid()->toString();

            // Save Transaction
            Transaction::create([
                'session_id' => $sessionId,
                'token' => $token,
                'amount' => $amount,
                'client_document' => $document,
                'status' => 'pending',
                'expires_at' => now()->addMinutes(15),
            ]);

            // Simulate sending email (Log it for now)
            Log::info("Email sent to {$user->email} with Token: {$token} and SessionID: {$sessionId}");
            // In a real app: Mail::to($user->email)->send(new PaymentTokenMail($token, $sessionId));

            return $this->response(true, '00', 'Token enviado al correo. Confirme el pago.', [
                'session_id' => $sessionId,
                // 'token' => $token // Uncomment for testing purposes if email is not set up
            ]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $this->response(false, '500', 'Error interno del servidor.');
        }
    }

    /**
     * Confirm a payment.
     *
     * @param string $sessionId
     * @param string $token
     * @return array
     */
    public function confirmPayment($sessionId, $token)
    {
        try {
            $transaction = Transaction::where('session_id', $sessionId)
                ->where('token', $token)
                ->where('status', 'pending')
                ->first();

            if (!$transaction) {
                return $this->response(false, '04', 'Transacción inválida o token incorrecto.');
            }

            if ($transaction->expires_at < now()) {
                $transaction->status = 'expired';
                $transaction->save();
                return $this->response(false, '05', 'El token ha expirado.');
            }

            $user = User::where('document', $transaction->client_document)->first();

            if ($user->balance < $transaction->amount) {
                return $this->response(false, '03', 'Saldo insuficiente al momento de confirmar.');
            }

            // Deduct balance
            $user->balance -= $transaction->amount;
            $user->save();

            // Update transaction
            $transaction->status = 'confirmed';
            $transaction->save();

            return $this->response(true, '00', 'Pago realizado con éxito.', ['new_balance' => $user->balance]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $this->response(false, '500', 'Error interno del servidor.');
        }
    }

    /**
     * Get wallet balance.
     *
     * @param string $document
     * @param string $cellphone
     * @return array
     */
    public function getBalance($document, $cellphone)
    {
        try {
            $user = User::where('document', $document)->where('cellphone', $cellphone)->first();

            if (!$user) {
                return $this->response(false, '02', 'Cliente no encontrado o datos incorrectos.');
            }

            return $this->response(true, '00', 'Consulta exitosa.', ['balance' => $user->balance]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $this->response(false, '500', 'Error interno del servidor.');
        }
    }

    /**
     * Helper to format response.
     */
    private function response($success, $codError, $messageError, $data = [])
    {
        return [
            'success' => $success,
            'cod_error' => $codError,
            'message_error' => $messageError,
            'data' => $data,
        ];
    }
}
