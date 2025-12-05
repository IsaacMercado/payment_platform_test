<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Wallet;
use App\Services\WalletSoapService;
use Tests\TestCase;

class BalanceTest extends TestCase
{
    protected WalletSoapService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WalletSoapService();
        
        // Limpiar colecciones
        Client::truncate();
        Wallet::truncate();
    }

    /** @test */
    public function it_retrieves_balance_successfully()
    {
        // Crear cliente usando registerClient
        $this->service->registerClient(
            document: '123456789',
            name: 'Test User',
            email: 'test@test.com',
            cellphone: '3001234567'
        );
        
        // Recargar para dar balance
        $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 150000
        );

        $response = $this->service->getBalance(
            document: '123456789',
            cellphone: '3001234567'
        );

        $this->assertTrue($response['success']);
        $this->assertEquals('00', $response['cod_error']);
        $this->assertEquals('123456789', $response['data']['document']);
        $this->assertEquals('Test User', $response['data']['name']);
        $this->assertEquals(150000, $response['data']['balance']);
        $this->assertEquals('USD', $response['data']['currency']);
    }

    /** @test */
    public function it_fails_when_client_not_found()
    {
        $response = $this->service->getBalance(
            document: '999999999',
            cellphone: '3009999999'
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

        // Consultar con celular incorrecto
        $response = $this->service->getBalance(
            document: '123456789',
            cellphone: '3009999999' // Celular incorrecto
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('02', $response['cod_error']);
    }

    /** @test */
    public function it_returns_current_balance_after_transactions()
    {
        // Crear cliente
        $this->service->registerClient(
            document: '123456789',
            name: 'Test User',
            email: 'test@test.com',
            cellphone: '3001234567'
        );
        
        // Recargar para establecer balance
        $this->service->rechargeWallet(
            document: '123456789',
            cellphone: '3001234567',
            value: 75000
        );

        $response = $this->service->getBalance(
            document: '123456789',
            cellphone: '3001234567'
        );

        $this->assertTrue($response['success']);
        $this->assertEquals(75000, $response['data']['balance']);
    }

    /** @test */
    public function it_validates_both_document_and_cellphone_are_required()
    {
        $client = Client::create([
            'document' => '123456789',
            'name' => 'Test User',
            'email' => 'test@test.com',
            'cellphone' => '3001234567'
        ]);

        // Intentar con documento vacío
        $response = $this->service->getBalance(
            document: '',
            cellphone: '3001234567'
        );

        $this->assertFalse($response['success']);
    }
}
