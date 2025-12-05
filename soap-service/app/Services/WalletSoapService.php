<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\PaymentSession;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use App\Mail\PaymentTokenMail;

/**
 * Servicio SOAP para manejo de billetera virtual
 *
 * @service WalletService
 */
class WalletSoapService
{
    /**
     * Registrar un nuevo cliente
     *
     * @param string $document Documento de identidad
     * @param string $name Nombre completo
     * @param string $email Correo electrónico
     * @param string $cellphone Número de celular
     * @return array{success: bool, cod_error: string, message_error: string, data: array}
     */
    public function registerClient($document, $name, $email, $cellphone)
    {
        $client = null;
        $wallet = null;

        try {
            // Validar datos de entrada
            $validator = Validator::make([
                'document' => $document,
                'name' => $name,
                'email' => $email,
                'cellphone' => $cellphone,
            ], [
                'document' => 'required|string|min:6|max:20',
                'name' => 'required|string|min:3|max:255',
                'email' => 'required|email|max:255',
                'cellphone' => 'required|string|min:10|max:20',
            ]);

            if ($validator->fails()) {
                return $this->errorResponse('01', 'Datos inválidos: ' . $validator->errors()->first());
            }

            // Verificar si el cliente ya existe
            if (Client::where('document', $document)->orWhere('email', $email)->exists()) {
                return $this->errorResponse('02', 'El cliente ya existe con ese documento o email');
            }

            // Crear cliente
            $client = Client::create([
                'document' => $document,
                'name' => $name,
                'email' => $email,
                'phone' => $cellphone,
                'status' => 'active',
                'metadata' => ['source' => 'soap'],
            ]);

            // Crear billetera asociada
            $wallet = Wallet::create([
                'client_id' => $client->_id,
                'balance' => 0.00,
                'currency' => 'USD',
                'status' => 'active',
            ]);

            return $this->successResponse('Cliente registrado exitosamente', [
                'client_id' => (string) $client->_id,
                'document' => $client->document,
                'name' => $client->name,
                'email' => $client->email,
                'wallet_balance' => $wallet->balance,
            ]);
        } catch (\Exception $e) {
            if ($wallet && $wallet->exists) {
                $wallet->delete();
            }

            if ($client && $client->exists) {
                $client->delete();
            }

            Log::error('Error en registerClient', [
                'error' => $e->getMessage(),
                'document' => $document ?? null,
            ]);
            return $this->errorResponse('500', 'Error interno del servidor');
        }
    }

    /**
     * Recargar saldo de billetera
     *
     * @param string $document Documento de identidad
     * @param string $cellphone Número de celular
     * @param float $value Valor a recargar
     * @return array{success: bool, cod_error: string, message_error: string, data: array}
     */
    public function rechargeWallet($document, $cellphone, $value)
    {
        try {
            // Validar datos
            $validator = Validator::make([
                'document' => $document,
                'cellphone' => $cellphone,
                'value' => $value,
            ], [
                'document' => 'required|string',
                'cellphone' => 'required|string',
                'value' => 'required|numeric|min:1',
            ]);

            if ($validator->fails()) {
                return $this->errorResponse('01', 'Datos inválidos: ' . $validator->errors()->first());
            }

            // Buscar cliente
            $client = Client::findByDocumentAndPhone($document, $cellphone);

            if (!$client) {
                return $this->errorResponse('02', 'Cliente no encontrado o datos incorrectos');
            }

            $wallet = $client->wallet;

            if (!$wallet || $wallet->status !== 'active') {
                return $this->errorResponse('03', 'Billetera no disponible');
            }

            try {
                // Crear transacción
                $transaction = Transaction::create([
                    'wallet_id' => $wallet->_id,
                    'client_id' => $client->_id,
                    'type' => Transaction::TYPE_DEPOSIT,
                    'amount' => $value,
                    'currency' => 'USD',
                    'status' => Transaction::STATUS_PENDING,
                    'balance_before' => $wallet->balance,
                    'description' => 'Recarga de billetera',
                ]);

                // Agregar fondos (con optimistic locking)
                $wallet->addFunds($value);

                // Completar transacción
                $transaction->balance_after = $wallet->balance;
                $transaction->markAsCompleted();

                return $this->successResponse('Recarga exitosa', [
                    'transaction_id' => (string) $transaction->_id,
                    'previous_balance' => $transaction->balance_before,
                    'amount_added' => $value,
                    'new_balance' => $wallet->balance,
                ]);
            } catch (\Exception $e) {
                if (isset($transaction)) {
                    $transaction->markAsFailed();
                }
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('Error en rechargeWallet', [
                'error' => $e->getMessage(),
                'document' => $document ?? null,
            ]);
            return $this->errorResponse('500', 'Error interno del servidor');
        }
    }

    /**
     * Iniciar un pago (genera token)
     *
     * @param string $document Documento de identidad
     * @param float $amount Monto a pagar
     * @param string|null $description Descripción del pago
     * @return array{success: bool, cod_error: string, message_error: string, data: array}
     */
    public function pay($document, $amount, $description = null)
    {
        try {
            // Validar datos
            $validator = Validator::make([
                'document' => $document,
                'amount' => $amount,
            ], [
                'document' => 'required|string',
                'amount' => 'required|numeric|min:1',
            ]);

            if ($validator->fails()) {
                return $this->errorResponse('01', 'Datos inválidos: ' . $validator->errors()->first());
            }

            // Buscar cliente
            $client = Client::where('document', $document)
                ->where('status', 'active')
                ->first();

            if (!$client) {
                return $this->errorResponse('02', 'Cliente no encontrado');
            }

            $wallet = $client->wallet;

            if (!$wallet || $wallet->status !== 'active') {
                return $this->errorResponse('03', 'Billetera no disponible');
            }

            // Verificar saldo suficiente
            if (!$wallet->hasSufficientBalance($amount)) {
                return $this->errorResponse('04', 'Saldo insuficiente', [
                    'current_balance' => $wallet->balance,
                    'required_amount' => $amount,
                ]);
            }

            // Generar token y hashear
            $token = PaymentSession::generateToken();
            $tokenHash = PaymentSession::hashToken($token);

            // Crear sesión de pago
            $session = PaymentSession::create([
                'wallet_id' => $wallet->_id,
                'client_id' => $client->_id,
                'amount' => $amount,
                'currency' => 'USD',
                'token_hash' => $tokenHash,
                'status' => PaymentSession::STATUS_PENDING,
                'purchase_details' => [
                    'description' => $description ?? 'Pago desde billetera',
                ],
            ]);

            // Enviar correo con el token
            $this->sendPaymentTokenMail($client, $token, $amount);

            return $this->successResponse('Token enviado al correo electrónico', [
                'session_id' => $session->session_id,
                'amount' => $session->amount,
                'email_sent_to' => $client->email,
                'expires_at' => $session->expires_at->toIso8601String(),
                // 'token' => $token, // Descomentar solo para testing
            ]);
        } catch (\Exception $e) {
            Log::error('Error en pay', [
                'error' => $e->getMessage(),
                'document' => $document ?? null,
            ]);
            return $this->errorResponse('500', 'Error al iniciar el pago');
        }
    }

    /**
     * Confirmar un pago con token
     *
     * @param string $sessionId ID de sesión
     * @param string $token Token de 6 dígitos
     * @return array{success: bool, cod_error: string, message_error: string, data: array}
     */
    public function confirmPayment($sessionId, $token)
    {
        try {
            // Validar datos
            $validator = Validator::make([
                'sessionId' => $sessionId,
                'token' => $token,
            ], [
                'sessionId' => 'required|string',
                'token' => 'required|string|size:6',
            ]);

            if ($validator->fails()) {
                return $this->errorResponse('01', 'Datos inválidos: ' . $validator->errors()->first());
            }

            // Buscar sesión
            $session = PaymentSession::findBySessionId($sessionId);

            if (!$session) {
                return $this->errorResponse('02', 'Sesión de pago no encontrada');
            }

            // Verificar estado
            if ($session->status !== PaymentSession::STATUS_PENDING) {
                if ($session->status === PaymentSession::STATUS_FAILED) {
                    return $this->errorResponse('05', 'Máximo de intentos alcanzado');
                }
                return $this->errorResponse('03', 'La sesión ya fue procesada o expiró');
            }

            // Verificar expiración
            if ($session->isExpired()) {
                $session->status = PaymentSession::STATUS_EXPIRED;
                $session->save();
                return $this->errorResponse('04', 'La sesión ha expirado');
            }

            // Verificar intentos máximos
            if ($session->attempts >= $session->max_attempts) {
                $session->status = PaymentSession::STATUS_FAILED;
                $session->save();
                return $this->errorResponse('05', 'Máximo de intentos alcanzado');
            }

            // Verificar token
            if (!$session->verifyToken($token)) {
                $session->incrementAttempts();
                return $this->errorResponse('06', 'Token incorrecto', [
                    'remaining_attempts' => $session->max_attempts - $session->attempts,
                ]);
            }

            $wallet = $session->wallet;

            // Verificar saldo nuevamente
            if (!$wallet->hasSufficientBalance($session->amount)) {
                return $this->errorResponse('07', 'Saldo insuficiente al momento de confirmar');
            }

            try {
                // Crear transacción
                $transaction = Transaction::create([
                    'wallet_id' => $wallet->_id,
                    'client_id' => $session->client_id,
                    'type' => Transaction::TYPE_PURCHASE,
                    'amount' => $session->amount,
                    'currency' => $session->currency,
                    'status' => Transaction::STATUS_PENDING,
                    'balance_before' => $wallet->balance,
                    'description' => 'Pago confirmado',
                    'metadata' => [
                        'session_id' => $session->session_id,
                    ],
                ]);

                // Descontar fondos
                $wallet->deductFunds($session->amount);

                // Completar transacción
                $transaction->balance_after = $wallet->balance;
                $transaction->markAsCompleted();

                // Confirmar sesión
                $session->markAsConfirmed();

                return $this->successResponse('Pago realizado con éxito', [
                    'transaction_id' => (string) $transaction->_id,
                    'session_id' => $session->session_id,
                    'amount_paid' => $transaction->amount,
                    'previous_balance' => $transaction->balance_before,
                    'new_balance' => $wallet->balance,
                ]);
            } catch (\Exception $e) {
                if (isset($transaction)) {
                    $transaction->markAsFailed();
                }
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('Error en confirmPayment', [
                'error' => $e->getMessage(),
                'session_id' => $sessionId ?? null,
            ]);
            return $this->errorResponse('500', 'Error al confirmar el pago');
        }
    }

    /**
     * Consultar saldo de billetera
     *
     * @param string $document Documento de identidad
     * @param string $cellphone Número de celular
     * @return array{success: bool, cod_error: string, message_error: string, data: array}
     */
    public function getBalance($document, $cellphone)
    {
        try {
            // Validar datos
            $validator = Validator::make([
                'document' => $document,
                'cellphone' => $cellphone,
            ], [
                'document' => 'required|string',
                'cellphone' => 'required|string',
            ]);

            if ($validator->fails()) {
                return $this->errorResponse('01', 'Datos inválidos: ' . $validator->errors()->first());
            }

            // Buscar cliente
            $client = Client::findByDocumentAndPhone($document, $cellphone);

            if (!$client) {
                return $this->errorResponse('02', 'Cliente no encontrado o datos incorrectos');
            }

            $wallet = $client->wallet;

            if (!$wallet) {
                return $this->errorResponse('03', 'Billetera no encontrada');
            }

            return $this->successResponse('Consulta exitosa', [
                'name' => $client->name,
                'document' => $client->document,
                'balance' => $wallet->balance,
                'currency' => $wallet->currency,
                'formatted_balance' => number_format($wallet->balance, 2, '.', ','),
                'wallet_status' => $wallet->status,
            ]);
        } catch (\Exception $e) {
            Log::error('Error en getBalance', [
                'error' => $e->getMessage(),
                'document' => $document ?? null,
            ]);
            return $this->errorResponse('500', 'Error al consultar saldo');
        }
    }

    private function sendPaymentTokenMail(Client $client, string $token, float $amount): void
    {
        $mail = new PaymentTokenMail($token, $amount);
        $queueDriver = config('queue.default', 'sync');

        try {
            if ($queueDriver === 'sync') {
                Mail::to($client->email)->send($mail);
                return;
            }

            Mail::to($client->email)->queue($mail);
        } catch (\Exception $e) {
            Log::error('Error al enviar token por correo', [
                'email' => $client->email,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Respuesta exitosa estandarizada
     */
    private function successResponse(string $message, array $data = []): array
    {
        return [
            'success' => true,
            'cod_error' => '00',
            'message_error' => $message,
            'data' => $data,
        ];
    }

    /**
     * Respuesta de error estandarizada
     */
    private function errorResponse(string $code, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'cod_error' => $code,
            'message_error' => $message,
            'data' => $data,
        ];
    }
}
