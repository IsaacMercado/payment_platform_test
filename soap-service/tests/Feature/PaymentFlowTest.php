<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\PaymentSession;
use App\Services\WalletSoapService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    protected WalletSoapService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WalletSoapService();
        Mail::fake();
        
        // Limpiar colecciones
        Client::truncate();
        Wallet::truncate();
        Transaction::truncate();
        PaymentSession::truncate();
    }

    /** @test */
    public function it_initiates_payment_successfully()
    {
        // Crear cliente con saldo
        $client = $this->createClientWithBalance(100000);

        $response = $this->service->pay(
            document: '123456789',
            amount: 50000,
            description: 'Test purchase'
        );

        $this->assertTrue($response['success']);
        $this->assertEquals('00', $response['cod_error']);
        $this->assertArrayHasKey('session_id', $response['data']);
        $this->assertEquals(50000, $response['data']['amount']);
        $this->assertStringContainsString('test@test.com', $response['data']['email_sent_to']);

        // Verificar que se creó la sesión
        $this->assertEquals(1, PaymentSession::count());
        
        $session = PaymentSession::first();
        $this->assertEquals('pending', $session->status);
        $this->assertEquals(50000, (float)$session->amount);
    }

    /** @test */
    public function it_fails_payment_when_insufficient_balance()
    {
        $client = $this->createClientWithBalance(30000);

        $response = $this->service->pay(
            document: '123456789',
            amount: 50000,
            description: 'Test purchase'
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('04', $response['cod_error']);
        
        // No debería crear sesión de pago
        $this->assertEquals(0, PaymentSession::count());
    }

    /** @test */
    public function it_confirms_payment_with_correct_token()
    {
        // Crear cliente y sesión de pago
        $client = $this->createClientWithBalance(100000);
        $token = '123456';
        $session = $this->createPaymentSession($client, 50000, $token);

        $response = $this->service->confirmPayment(
            sessionId: $session->session_id,
            token: $token
        );

        $this->assertTrue($response['success']);
        $this->assertEquals('00', $response['cod_error']);
        $this->assertEquals(50000, $response['data']['amount_paid']);
        $this->assertEquals(100000, $response['data']['previous_balance']);
        $this->assertEquals(50000, $response['data']['new_balance']);

        // Verificar que se descontó el saldo
        $wallet = Wallet::where('client_id', $client->_id)->first();
        $this->assertEquals(50000, (float)$wallet->balance);

        // Verificar que se creó la transacción
        $this->assertDatabaseHas('transactions', [
            'type' => 'purchase',
            'amount' => 50000,
            'status' => 'completed'
        ]);

        // Verificar que la sesión se marcó como confirmada
        $session->refresh();
        $this->assertEquals('confirmed', $session->status);
    }

    /** @test */
    public function it_fails_payment_with_incorrect_token()
    {
        $client = $this->createClientWithBalance(100000);
        $correctToken = '123456';
        $session = $this->createPaymentSession($client, 50000, $correctToken);

        $response = $this->service->confirmPayment(
            sessionId: $session->session_id,
            token: '999999' // Token incorrecto
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('06', $response['cod_error']);

        // El saldo no debería cambiar
        $wallet = Wallet::where('client_id', $client->_id)->first();
        $this->assertEquals(100000, (float)$wallet->balance);

        // No debería crear transacción
        $this->assertEquals(0, Transaction::where('type', 'purchase')->count());
    }

    /** @test */
    public function it_fails_payment_when_session_expired()
    {
        $client = $this->createClientWithBalance(100000);
        $token = '123456';
        
        // Crear sesión expirada
        $session = PaymentSession::create([
            'session_id' => 'SES-TEST-123',
            'wallet_id' => Wallet::where('client_id', $client->_id)->first()->_id,
            'client_id' => $client->_id,
            'amount' => 50000,
            'token_hash' => PaymentSession::hashToken($token),
            'status' => 'pending',
            'expires_at' => now()->subMinutes(5) // Expirado hace 5 minutos
        ]);

        $response = $this->service->confirmPayment(
            sessionId: $session->session_id,
            token: $token
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('04', $response['cod_error']);
    }

    /** @test */
    public function it_fails_payment_after_max_attempts()
    {
        $client = $this->createClientWithBalance(100000);
        $correctToken = '123456';
        $session = $this->createPaymentSession($client, 50000, $correctToken);

        // Realizar 3 intentos fallidos
        for ($i = 0; $i < 3; $i++) {
            $response = $this->service->confirmPayment(
                sessionId: $session->session_id,
                token: '999999'
            );
            $this->assertFalse($response['success']);
        }

        // El cuarto intento (incluso con token correcto) debería fallar
        $response = $this->service->confirmPayment(
            sessionId: $session->session_id,
            token: $correctToken
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('05', $response['cod_error']);

        // Verificar que la sesión está en estado failed
        $session->refresh();
        $this->assertEquals('failed', $session->status);
    }

    /** @test */
    public function it_fails_when_session_not_found()
    {
        $response = $this->service->confirmPayment(
            sessionId: 'INVALID-SESSION-ID',
            token: '123456'
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('02', $response['cod_error']);
    }

    /** @test */
    public function it_prevents_double_spending()
    {
        $client = $this->createClientWithBalance(100000);
        $token = '123456';
        $session = $this->createPaymentSession($client, 50000, $token);

        // Primera confirmación (exitosa)
        $response1 = $this->service->confirmPayment(
            sessionId: $session->session_id,
            token: $token
        );

        $this->assertTrue($response1['success']);

        // Intentar confirmar la misma sesión nuevamente
        $response2 = $this->service->confirmPayment(
            sessionId: $session->session_id,
            token: $token
        );

        $this->assertFalse($response2['success']);
        
        // El saldo solo debería descontarse una vez
        $wallet = Wallet::where('client_id', $client->_id)->first();
        $this->assertEquals(50000, (float)$wallet->balance);
    }

    // Helper methods

    protected function createClientWithBalance(float $balance): Client
    {
        $client = Client::create([
            'document' => '123456789',
            'name' => 'Test User',
            'email' => 'test@test.com',
            'cellphone' => '3001234567'
        ]);

        Wallet::create([
            'client_id' => $client->_id,
            'balance' => $balance,
            'currency' => 'USD',
            'status' => 'active'
        ]);

        return $client;
    }

    protected function createPaymentSession(Client $client, float $amount, string $token): PaymentSession
    {
        $wallet = Wallet::where('client_id', $client->_id)->first();

        return PaymentSession::create([
            'session_id' => 'SES-' . date('Ymd') . '-' . strtoupper(substr(md5( rand()), 0, 9)),
            'wallet_id' => $wallet->_id,
            'client_id' => $client->_id,
            'amount' => $amount,
            'token_hash' => PaymentSession::hashToken($token),
            'status' => 'pending',
            'expires_at' => now()->addMinutes(30)
        ]);
    }
}
