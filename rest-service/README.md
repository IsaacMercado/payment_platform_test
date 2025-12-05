## REST Service (NestJS)

API REST que actúa como puente entre los clientes externos y el servicio SOAP de la billetera virtual.

### 🚀 Características Clave

- Endpoints alineados con los requerimientos funcionales (`/clients/register`, `/wallet/*`).
- Autenticación por API Key (`x-api-key`).
- Rate limiting configurable y timeouts para las llamadas SOAP.
- Documentación OpenAPI disponible en `http://localhost:3000/docs`.

### 🧱 Prerrequisitos

- Node.js 18+
- pnpm 8+
- Variables de entorno definidas (ver `.env.example`).

### ⚙️ Configuración

```bash
cp .env.example .env
pnpm install
```

Variables relevantes:

| Variable | Descripción | Valor por defecto |
| --- | --- | --- |
| `REST_API_KEY` | API Key requerida en `x-api-key` | `change-me` |
| `SOAP_WSDL_URL` | URL del WSDL expuesto por el servicio SOAP | `http://soap-service:8000/soap?wsdl` |
| `SOAP_TIMEOUT_MS` | Tiempo máximo de espera por respuesta SOAP | `5000` |
| `THROTTLE_TTL_SECONDS` | Ventana (s) para rate limiting | `60` |
| `THROTTLE_LIMIT` | Máx. peticiones por ventana | `30` |

### ▶️ Ejecución

```bash
# Desarrollo con watch
pnpm run start:dev

# Producción
pnpm run start:prod
```

La API quedará disponible en `http://localhost:3000/api/v1`. El Swagger se sirve en `http://localhost:3000/docs` (usar el botón "Authorize" para definir el API Key).

### 🧩 Endpoints Principales

| Método | Ruta | Descripción |
| --- | --- | --- |
| `POST` | `/api/v1/clients/register` | Registrar cliente |
| `POST` | `/api/v1/wallet/recharge` | Recargar billetera |
| `POST` | `/api/v1/wallet/pay` | Generar token de pago |
| `POST` | `/api/v1/wallet/confirm` | Confirmar pago |
| `GET` | `/api/v1/wallet/balance` | Consultar saldo |
| `GET` | `/api/v1/health` | Health check público |

Todos los endpoints (excepto `/health`) requieren el header `x-api-key`.

### 🛡️ Buenas Prácticas Incluidas

- Respuestas unificadas con la misma estructura que el SOAP (`success`, `cod_error`, `message_error`, `data`).
- Manejo estandarizado de errores SOAP (timeout, fault, comunicación).
- Logs estructurados para cada fallo en la integración SOAP.
- Interceptor de rate limiting para evitar abusos.

### 🧪 Próximos Pasos

- Agregar pruebas unitarias/e2e (pendiente por decisión del autor).
- Automatizar el despliegue con pipelines.

### 📚 Recursos

- Documentación general del proyecto en `../README.md` y `../docs/architecture.md`.
- Colección Postman incluida en la raíz del repositorio.
