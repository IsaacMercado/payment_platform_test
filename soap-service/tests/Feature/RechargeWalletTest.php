<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Services\WalletSoapService;
use Tests\TestCase;

class RechargeWalletTest extends TestCase
{
    protected WalletSoapService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WalletSoapService();
        
        // Limpiar colecciones
        Client::truncate();
        Wallet::truncate();
        Transaction::truncate();
    }

    /** @test */
    public function it_recharges_wallet_successfully()
    {
        // Usar registerClient para crear cliente con billetera
        $this->service->registerClient(
            document: '123456789',
            name: 'Test User',
            email: 'test@test.com',
            cellphone: '3001234567'
        );

        // Recargar billetera
        $response = $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 50000
        );

        $this->assertTrue($response['success']);
        $this->assertEquals('00', $response['cod_error']);
        $this->assertEquals(0, $response['data']['previous_balance']);
        $this->assertEquals(50000, $response['data']['amount_added']);
        $this->assertEquals(50000, $response['data']['new_balance']);

        // Verificar transacción creada
        $this->assertDatabaseHas('transactions', [
            'type' => 'deposit',
            'amount' => 50000,
            'status' => 'completed'
        ]);

        // Verificar balance actualizado
        $client = Client::where('document', '123456789')->first();
        $wallet = $client->wallet;
        $this->assertEquals(50000, (float)$wallet->balance);
    }

    /** @test */
    public function it_fails_when_client_not_found()
    {
        $response = $this->service->rechargeWallet(
            document: '999999999',
            cellphone: '3009999999',
            value: 50000
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('02', $response['cod_error']);
    }

    /** @test */
    public function it_fails_when_document_and_cellphone_dont_match()
    {
        // Crear cliente
        Client::create([
            'document' => '123456789',
            'name' => 'Test User',
            'email' => 'test@test.com',
            'cellphone' => '3001234567'
        ]);

        // Intentar recargar con celular incorrecto
        $response = $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3009999999', // Celular incorrecto
            value: 50000
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('02', $response['cod_error']);
    }

    /** @test */
    public function it_validates_minimum_recharge_amount()
    {
        // Crear cliente con billetera
        $client = Client::create([
            'document' => '123456789',
            'name' => 'Test User',
            'email' => 'test@test.com',
            'cellphone' => '3001234567'
        ]);

        Wallet::create([
            'client_id' => $client->_id,
            'balance' => 0
        ]);

        $response = $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 0 // Monto inválido
        );

        $this->assertFalse($response['success']);
    }

    /** @test */
    public function it_accumulates_balance_correctly()
    {
        // Crear cliente con billetera usando el servicio
        $this->service->registerClient(
            document: '123456789',
            name: 'Test User',
            email: 'test@test.com',
            cellphone: '3001234567'
        );
        
        // Dar balance inicial
        $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 100000
        );

        // Primera recarga
        $response1 = $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 50000
        );

        $this->assertTrue($response1['success']);
        $this->assertEquals(150000, $response1['data']['new_balance']);

        // Segunda recarga
        $response2 = $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 25000
        );

        $this->assertTrue($response2['success']);
        $this->assertEquals(150000, $response2['data']['previous_balance']);
        $this->assertEquals(175000, $response2['data']['new_balance']);

        // Verificar balance final
        $client = Client::where('document', '123456789')->first();
        $wallet = $client->wallet;
        $this->assertEquals(175000, (float)$wallet->balance);
    }

    /** @test */
    public function it_creates_transaction_record_for_each_recharge()
    {
        // Crear cliente usando registerClient
        $this->service->registerClient(
            document: '123456789',
            name: 'Test User',
            email: 'test@test.com',
            cellphone: '3001234567'
        );

        // Realizar 3 recargas
        $this->service->rechargeWallet('123456789', '3001234567', 10000);
        $this->service->rechargeWallet('123456789', '3001234567', 20000);
        $this->service->rechargeWallet('123456789', '3001234567', 30000);

        // Verificar que se crearon 3 transacciones
        $this->assertEquals(3, Transaction::count());
        $this->assertEquals(3, Transaction::where('type', 'deposit')->count());
    }
}
