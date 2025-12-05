<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\PaymentSession;
use Illuminate\Database\Seeder;

class DemoWalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Crea datos de demostración para facilitar pruebas manuales:
     * - 5 clientes con diferentes perfiles
     * - Billeteras con saldos variados  
     * - Transacciones de ejemplo
     * - Sesión de pago pendiente para testing
     */
    public function run(): void
    {
        // Limpiar datos existentes
        Client::truncate();
        Wallet::truncate();
        Transaction::truncate();
        PaymentSession::truncate();

        echo "🌱 Creando datos de demostración...\n\n";

        // Cliente 1: Sin saldo
        $client1 = $this->createClient(
            document: '111111111',
            name: 'María García',
            email: 'maria.garcia@demo.com',
            cellphone: '3001111111',
            balance: 0
        );
        echo "✓ Cliente 1: María García (Sin saldo)\n";

        // Cliente 2: Saldo bajo
        $client2 = $this->createClient(
            document: '222222222',
            name: 'Carlos Rodríguez',
            email: 'carlos.rodriguez@demo.com',
            cellphone: '3002222222',
            balance: 50000
        );
        $this->createTransaction($client2, 'deposit', 50000, 0, 50000);
        echo "✓ Cliente 2: Carlos Rodríguez ($50,000)\n";

        // Cliente 3: Saldo medio con historial
        $client3 = $this->createClient(
            document: '333333333',
            name: 'Ana Martínez',
            email: 'ana.martinez@demo.com',
            cellphone: '3003333333',
            balance: 125000
        );
        $this->createTransaction($client3, 'deposit', 100000, 0, 100000);
        $this->createTransaction($client3, 'deposit', 50000, 100000, 150000);
        $this->createTransaction($client3, 'purchase', -25000, 150000, 125000);
        echo "✓ Cliente 3: Ana Martínez ($125,000)\n";

        // Cliente 4: Saldo alto
        $client4 = $this->createClient(
            document: '444444444',
            name: 'Luis Fernández',
            email: 'luis.fernandez@demo.com',
            cellphone: '3004444444',
            balance: 500000
        );
        $this->createTransaction($client4, 'deposit', 300000, 0, 300000);
        $this->createTransaction($client4, 'deposit', 200000, 300000, 500000);
        echo "✓ Cliente 4: Luis Fernández ($500,000)\n";

        // Cliente 5: Saldo muy alto con muchas transacciones
        $client5 = $this->createClient(
            document: '555555555',
            name: 'Laura Sánchez',
            email: 'laura.sanchez@demo.com',
            cellphone: '3005555555',
            balance: 880000
        );
        $balance = 0;
        // Múltiples depósitos
        $balance = $this->createTransaction($client5, 'deposit', 500000, $balance, $balance + 500000);
        $balance = $this->createTransaction($client5, 'deposit', 300000, $balance, $balance + 300000);
        $balance = $this->createTransaction($client5, 'deposit', 200000, $balance, $balance + 200000);
        
        // Algunas compras
        $balance = $this->createTransaction($client5, 'purchase', -50000, $balance, $balance - 50000);
        $balance = $this->createTransaction($client5, 'purchase', -30000, $balance, $balance - 30000);
        $balance = $this->createTransaction($client5, 'purchase', -40000, $balance, $balance - 40000);
        echo "✓ Cliente 5: Laura Sánchez ($880,000)\n";

        // Crear sesión de pago pendiente para testing
        $wallet3 = Wallet::where('client_id', $client3->_id)->first();
        $token = '123456'; // Token de prueba
        PaymentSession::create([
            'session_id' => 'SES-DEMO-' . strtoupper(substr(md5(rand()), 0, 9)),
            'wallet_id' => $wallet3->_id,
            'client_id' => $client3->_id,
            'amount' => 25000,
            'token_hash' => PaymentSession::hashToken($token),
            'status' => 'pending',
            'expires_at' => now()->addMinutes(30),
            'purchase_details' => [
                'description' => 'Compra de demostración',
                'token_preview' => '12****'
            ]
        ]);
        echo "✓ Sesión de pago demo creada (Token: 123456)\n";

        echo "\n✅ Datos de demostración creados exitosamente!\n";
        echo "\n📋 Resumen de clientes:\n";
        echo "   1. María García    - Doc: 111111111 - Cel: 3001111111 - Saldo: $0\n";
        echo "   2. Carlos Rodríguez - Doc: 222222222 - Cel: 3002222222 - Saldo: $50,000\n";
        echo "   3. Ana Martínez    - Doc: 333333333 - Cel: 3003333333 - Saldo: $125,000\n";
        echo "   4. Luis Fernández  - Doc: 444444444 - Cel: 3004444444 - Saldo: $500,000\n";
        echo "   5. Laura Sánchez   - Doc: 555555555 - Cel: 3005555555 - Saldo: $880,000\n";
        echo "\n💡 Para confirmar el pago demo: Session ID visible en BD, Token: 123456\n\n";
    }

    private function createClient(string $document, string $name, string $email, string $cellphone, float $balance): Client
    {
        $client = Client::create([
            'document' => $document,
            'name' => $name,
            'email' => $email,
            'cellphone' => $cellphone,
            'created_at' => now()
        ]);

        Wallet::create([
            'client_id' => $client->_id,
            'balance' => $balance,
            'currency' => 'USD',
            'status' => 'active',
            'version' => 0
        ]);

        return $client;
    }

    private function createTransaction(Client $client, string $type, float $amount, float $balanceBefore, float $balanceAfter): float
    {
        $wallet = Wallet::where('client_id', $client->_id)->first();

        Transaction::create([
            'wallet_id' => $wallet->_id,
            'client_id' => $client->_id,
            'type' => $type,
            'amount' => abs($amount),
            'currency' => 'USD',
            'status' => 'completed',
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'description' => $type === 'deposit' ? 'Recarga de billetera' : 'Compra realizada',
            'completed_at' => now(),
            'created_at' => now()->subDays(rand(1, 30))
        ]);

        return $balanceAfter;
    }
}
