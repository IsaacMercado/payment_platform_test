# SOAP Service (Laravel)

Servicio SOAP que implementa las operaciones centrales de la billetera virtual. Es el único componente con acceso directo a MongoDB y el responsable de enviar el token de confirmación por correo electrónico.

## 🧱 Stack

- Laravel 11 + PHP 8.2
- MongoDB (colecciones `clients`, `wallets`, `transactions`, `payment_sessions`)
- Mailpit (SMTP `mailpit:1025`) para visualizar los correos de token
- Laminas SOAP para la generación dinámica del WSDL

## 🚀 Endpoints

- `GET  /soap` (`?wsdl`) → descarga del WSDL
- `POST /soap` → endpoint SOAP
- `GET  /health` → health check JSON

## ⚙️ Configuración

```bash
cp .env.example .env
composer install
php artisan key:generate
```

Variables clave (`.env`):

| Variable | Descripción | Default |
| --- | --- | --- |
| `DB_CONNECTION`/`DB_*` | Conexión a MongoDB | `mongodb` / `mongodb:27017` |
| `MAIL_HOST`, `MAIL_PORT` | Host SMTP (Mailpit/Mailhog) | `mailpit`, `1025` |
| `QUEUE_CONNECTION` | Driver de colas (`sync`, `database`, etc.) | `database` |

## ▶️ Ejecución

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Con Docker Compose no necesitas ejecutar comandos manuales; el servicio se publica automáticamente en `http://localhost:8000`.

## ✉️ Envío de token

- Los correos se envían a través de Mailpit.
- Si `QUEUE_CONNECTION` ≠ `sync`, los correos se encolan automáticamente (`PaymentTokenMail` implementa `ShouldQueue`).
- En los logs solo se muestra un `token_preview` para evitar exponer el token completo.

## 👮 Estándar de respuestas

Todas las operaciones responden con la estructura definida en los requerimientos:

```json
{
  "success": true,
  "cod_error": "00",
  "message_error": "Mensaje descriptivo",
  "data": { "..." }
}
```

## 🛠️ Comandos útiles

- `php artisan migrate` → crea las colecciones necesarias cuando se usa un conector SQL (no requerido para Mongo, pero se mantiene para compatibilidad).
- `php artisan queue:work` → procesa correos cuando se usa un driver distinto a `sync`.
- `php artisan tinker` → inspección manual de colecciones.

## 🔭 Observabilidad

- Logs estructurados (`storage/logs/laravel.log`) con `session_id`, `document` y `cod_error`.
- Health check (`/health`) consumido por el servicio REST para componer monitoreo.

## 📌 Próximos pasos

- Añadir pruebas Feature/Unit (pendiente a propósito para enfocarlas luego).
- Exponer métricas (Prometheus) y tracing distribuido si se requiere en producción.<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
