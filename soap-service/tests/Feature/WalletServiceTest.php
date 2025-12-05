<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Wallet;
use App\Services\WalletSoapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    protected WalletSoapService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WalletSoapService();
        
        // Limpiar colecciones antes de cada test
        Client::truncate();
        Wallet::truncate();
    }

    /** @test */
    public function it_registers_a_client_successfully()
    {
        $response = $this->service->registerClient(
            document: '123456789',
            name: 'Juan Perez',
            email: 'juan.perez@test.com',
            cellphone: '3001234567'
        );

        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['cod_error']);
        $this->assertArrayHasKey('client_id', $response['data']);
        $this->assertEquals('123456789', $response['data']['document']);
        $this->assertEquals(0, $response['data']['wallet_balance']);

        // Verificar que el cliente existe en BD
        $this->assertDatabaseHas('clients', [
            'document' => '123456789',
            'email' => 'juan.perez@test.com'
        ]);

        // Verificar que se creó la billetera
        $this->assertDatabaseHas('wallets', [
            'balance' => 0
        ]);
    }

    /** @test */
    public function it_fails_when_registering_client_with_duplicate_email()
    {
        // Crear cliente inicial
        Client::create([
            'document' => '111111111',
            'name' => 'Existing Client',
            'email' => 'test@test.com',
            'cellphone' => '3001111111'
        ]);

        $response = $this->service->registerClient(
            document: '222222222',
            name: 'New Client',
            email: 'test@test.com', // Email duplicado
            cellphone: '3002222222'
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('02', $response['cod_error']);
    }

    /** @test */
    public function it_fails_when_registering_client_with_duplicate_document()
    {
        // Crear cliente inicial
        Client::create([
            'document' => '123456789',
            'name' => 'Existing Client',
            'email' => 'existing@test.com',
            'cellphone' => '3001111111'
        ]);

        $response = $this->service->registerClient(
            document: '123456789', // Documento duplicado
            name: 'New Client',
            email: 'new@test.com',
            cellphone: '3002222222'
        );

        $this->assertFalse($response['success']);
        $this->assertEquals('02', $response['cod_error']);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $response = $this->service->registerClient(
            document: '',
            name: 'Test',
            email: 'test@test.com',
            cellphone: '3001234567'
        );

        $this->assertFalse($response['success']);
        $this->assertStringContainsString('inválidos', strtolower($response['message_error']));
    }

    /** @test */
    public function it_validates_email_format()
    {
        $response = $this->service->registerClient(
            document: '123456789',
            name: 'Test User',
            email: 'invalid-email',
            cellphone: '3001234567'
        );

        $this->assertFalse($response['success']);
    }

    /** @test */
    public function it_creates_wallet_automatically_on_registration()
    {
        $response = $this->service->registerClient(
            document: '987654321',
            name: 'Test User',
            email: 'wallet@test.com',
            cellphone: '3009876543'
        );

        $this->assertTrue($response['success']);

        $client = Client::where('document', '987654321')->first();
        $this->assertNotNull($client);

        $wallet = Wallet::where('client_id', $client->_id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals(0, $wallet->balance);
        $this->assertEquals('active', $wallet->status);
    }
}
