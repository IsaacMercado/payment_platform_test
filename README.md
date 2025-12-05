# Payment Platform - Prueba Técnica ePayco

Sistema de billetera virtual compuesto por dos microservicios que cumplen los requerimientos del ejercicio y facilitan su evaluación.

## 🚀 Quick Start

```bash
# 1. Clonar y configurar variables de entorno
cp rest-service/.env.example rest-service/.env
cp soap-service/.env.example soap-service/.env

# 2. Levantar servicios con Docker
docker compose up --build

# 3. Acceder a:
# - API REST (Swagger): http://localhost:3000/docs
# - Mailpit (ver tokens): http://localhost:8025
```

> 💡 Consulta [DOCKER.md](DOCKER.md) para más opciones de ejecución y [API.md](API.md) para códigos de error y flujos de uso.

---

## 🛠️ Scripts Principales

El proyecto incluye comandos npm para facilitar la gestión del entorno Docker/Podman. Para una guía completa, consulta [SCRIPTS.md](SCRIPTS.md).

```bash
npm run dev          # Iniciar entorno de desarrollo (con hot-reload)
npm run prod         # Iniciar entorno de producción
npm run logs         # Ver logs de todos los servicios
npm run clean        # Detener y limpiar contenedores/volúmenes
```

---

## 🏗️ Arquitectura

| Servicio | Stack | Rol | Puerto |
| --- | --- | --- | --- |
| **SOAP** | Laravel 11 + MongoDB | Opera la billetera (único acceso a BD) y emite correos con tokens | 8000 |
| **REST** | NestJS 10 | API pública que consume el SOAP, expone Swagger y aplica seguridad | 3000 |
| **Mailpit** | axllent/mailpit | Captura de correos para observar los tokens | 8025 UI / 1025 SMTP |

> 📖 Ver [docs/architecture.md](docs/architecture.md) para flujos y decisiones de diseño.

---

## ✅ Funcionalidades

- ✅ Registro de clientes con creación automática de billetera
- ✅ Recarga de saldo con registro de transacciones
- ✅ Flujo de pago que genera token de 6 dígitos y lo envía por correo
- ✅ Confirmación del pago validando token, sesión y saldo disponible
- ✅ Consulta de saldo por documento y celular
- ✅ Health checks públicos para ambos servicios

---

## 🧪 Testing

El proyecto cuenta con una suite de pruebas automatizadas que cubren tanto la lógica de negocio (SOAP) como la integración (REST).

```bash
npm run test:all     # Ejecuta toda la suite (SOAP + REST)
npm run test:soap    # Tests unitarios y de feature en Laravel (PHPUnit)
npm run test:rest    # Tests E2E en NestJS (Jest)
```

---

## 📝 API REST

**Base URL**: `http://localhost:3000/api/v1`

| Método | Ruta | Descripción | Auth |
| --- | --- | --- | --- |
| `POST` | `/clients/register` | Registra cliente | API Key |
| `POST` | `/wallet/recharge` | Recarga billetera | API Key |
| `POST` | `/wallet/pay` | Inicia pago y envía token | API Key |
| `POST` | `/wallet/confirm` | Confirma pago | API Key |
| `GET` | `/wallet/balance` | Consulta saldo (`document` y `cellphone` como query) | API Key |
| `GET` | `/health` | Health check público | ❌ |

### 🔑 Autenticación (API Key)

Para consumir los endpoints protegidos, es obligatorio enviar el API Key.

1. **¿Cuál es mi API Key?**
   - **Modo Desarrollo** (`npm run dev`): La key preconfigurada es `dev-api-key-12345` (ver `docker-compose.dev.yml`).
   - **Modo Producción** (`npm run prod`): Debes definir tu propia key en el archivo `rest-service/.env` (variable `REST_API_KEY`) antes de construir. Ver `rest-service/.env.example` para referencia.

2. **¿Cómo usarla?**
   - **Swagger**: Clic en el botón **Authorize**, ingresa la key y guarda.
   - **Headers HTTP**: Debes enviar el header `x-api-key`.

   ```bash
   # Ejemplo de petición
   curl -H "x-api-key: dev-api-key-12345" http://localhost:3000/api/v1/wallet/balance...
   ```

### Validaciones de Negocio

- **Documento**: 6-12 dígitos numéricos
- **Celular**: Exactamente 10 dígitos numéricos
- **Recarga**: Min $1
- **Pago**: Min $1

---

## 🔐 Seguridad

- **API Key**: Guard en todos los endpoints REST (excepto `/health`)
- **Rate Limiting**: Configurable vía `THROTTLE_TTL_SECONDS` y `THROTTLE_LIMIT`
- **Validación estricta**: `ValidationPipe` con `transform`, `whitelist` y `forbidNonWhitelisted`
- **Timeouts SOAP**: La capa REST corta llamadas que tarden más de `SOAP_TIMEOUT_MS`
- **Logging seguro**: Sin exposición de tokens ni mensajes internos
- **Precisión monetaria**: Uso de `decimal:2` para evitar errores de redondeo

---

## 📚 Documentación

- **Swagger**: [http://localhost:3000/docs](http://localhost:3000/docs) (usa el botón **Authorize** para cargar el API Key)
- **Colección Postman**: `wallet_SOAP.postman_collection.json`
- **Arquitectura**: [docs/architecture.md](docs/architecture.md)
- **Códigos de error y flujos**: [API.md](API.md)
- **Docker**: [DOCKER.md](DOCKER.md)
- **Health checks**: `/api//health` (REST) y `/health` (SOAP)

---

## ⚙️ Configuración

### Variables de Entorno Críticas

**REST Service** (`rest-service/.env`):
```env
REST_API_KEY=your-secure-api-key-here
SOAP_WSDL_URL=http://soap-service:8000/soap?wsdl
SOAP_TIMEOUT_MS=5000
THROTTLE_LIMIT=30
```

**SOAP Service** (`soap-service/.env`):
```env
DB_HOST=mongodb
DB_DATABASE=payment_platform
DB_USERNAME=admin
DB_PASSWORD=admin123
MAIL_HOST=mailpit
MAIL_PORT=1025
```

> 📋 Ver `.env.example` en cada servicio para documentación completa de todas las variables.

---

## 🐳 Ejecución Manual (sin Docker)

### SOAP Service

```bash
cd soap-service
composer install
cp .env.example .env
php artisan key:generate
php artisan serve  # http://localhost:8000
```

### REST Service

```bash
cd rest-service
pnpm install
cp .env.example .env
pnpm run start:dev  # http://localhost:3000
```

### MongoDB

```bash
# Requiere MongoDB corriendo en localhost:27017
# O configurar DB_HOST en .env
```

---

## 🔧 Troubleshooting

### SOAP WSDL no se genera

**Problema**: Error al acceder a `http://localhost:8000/soap?wsdl`

**Solución**:
```bash
# Verificar que el servicio SOAP esté corriendo
docker compose logs soap-service

# Reiniciar solo el servicio SOAP
docker compose restart soap-service
```

### Correos no se envían

**Problema**: Token no llega al email

**Solución**:
- Los tokens se envían a Mailpit, NO a emails reales
- Abrir [http://localhost:8025](http://localhost:8025) para ver los correos capturados
- Verificar que `MAIL_HOST=mailpit` y `MAIL_PORT=1025` en SOAP `.env`

### Error 502 desde REST a SOAP

**Problema**: `SOAP_COMM_ERROR` al llamar endpoints

**Solución**:
```bash
# Verificar conectividad entre servicios
docker compose exec rest-service ping soap-service

# Verificar SOAP_WSDL_URL en REST .env:
SOAP_WSDL_URL=http://soap-service:8000/soap?wsdl
```

### Rate Limit excedido

**Problema**: Error 429 Too Many Requests

**Solución**:
- Ajustar `THROTTLE_LIMIT` en `rest-service/.env` (default: 30)
- O esperar que pase el tiempo definido en `THROTTLE_TTL_SECONDS` (default: 60s)

### MongoDB connection failed

**Problema**: Error de conexión a base de datos

**Solución**:
```bash
# Verificar que MongoDB esté corriendo
docker compose ps mongodb

# Ver logs de MongoDB
docker compose logs mongodb

# Recrear contenedor de MongoDB
docker compose down mongodb
docker compose up -d mongodb
```

---

## 👤 Autor

Isaac Mercado — Prueba técnica para ePayco

---

## 📄 Licencia

Este proyecto es parte de una prueba técnica.
