<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Para desarrollo/demo, ejecutar seeder de datos de ejemplo
        // Uso: php artisan db:seed
        // O específicamente: php artisan db:seed --class=DemoWalletSeeder
        
        if (app()->environment(['local', 'development'])) {
            $this->call([
                DemoWalletSeeder::class,
            ]);
        } else {
            $this->command->warn('⚠️  Database seeding is disabled in ' . app()->environment() . ' environment.');
            $this->command->info('💡 To seed demo data, run: php artisan db:seed --class=DemoWalletSeeder');
        }
    }
}
