# SOAP Service - Laravel Setup

## Configuración de MongoDB

Este servicio usa MongoDB como base de datos principal mediante el paquete `mongodb/laravel-mongodb`.

### Dependencias Requeridas

El `Dockerfile` ya incluye la instalación de:
- PHP 8.3 FPM
- Extensión MongoDB para PHP (`pecl install mongodb`)
- Composer y dependencias de Laravel

### Instalación del Paquete MongoDB

En el contenedor Docker, ejecutar:

```bash
composer require mongodb/laravel-mongodb
```

### Configuración

1. **Variables de Entorno** (`.env`):
```env
DB_CONNECTION=mongodb
DB_HOST=mongodb           # Nombre del servicio en docker-compose
DB_PORT=27017
DB_DATABASE=payment_platform
DB_USERNAME=admin
DB_PASSWORD=admin123
```

2. **Archivo de Configuración**: 
Ya configurado en `config/database.php` con la conexión `mongodb`.

### Estructura de Colecciones

Las siguientes colecciones serán creadas:

- **clients**: Almacena información de clientes registrados
  - `documento` (string, unique)
  - `nombres` (string)
  - `email` (string, unique)
  - `celular` (string)
  - `created_at` (timestamp)
  - `updated_at` (timestamp)

- **wallets**: Billeteras asociadas a clientes
  - `client_id` (ObjectId, referencia a clients)
  - `documento` (string, indexed)
  - `saldo` (decimal)
  - `created_at` (timestamp)
  - `updated_at` (timestamp)

- **payment_sessions**: Sesiones de pago pendientes de confirmación
  - `session_id` (string, unique)
  - `wallet_id` (ObjectId)
  - `monto` (decimal)
  - `token` (string, 6 dígitos)
  - `estado` (enum: pending, confirmed, expired)
  - `expires_at` (timestamp)
  - `created_at` (timestamp)

### Modelos Eloquent

Los modelos deben extender de `MongoDB\Laravel\Eloquent\Model`:

```php
use MongoDB\Laravel\Eloquent\Model;

class Client extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'clients';
    // ...
}
```

## Comandos Útiles

### Ejecutar migraciones
```bash
php artisan migrate
```

### Crear un modelo
```bash
php artisan make:model Client
```

### Iniciar servidor de desarrollo
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

## Testing de Conexión

Para verificar que MongoDB está configurado correctamente:

```bash
php artisan tinker
>>> DB::connection()->getDatabaseName();
>>> DB::collection('test')->insert(['name' => 'test']);
```
