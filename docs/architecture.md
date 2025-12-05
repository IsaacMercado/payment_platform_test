# Arquitectura de la Billetera Virtual

La plataforma se divide en dos microservicios coordinados mediante Docker Compose y una base de datos MongoDB compartida.

```
[Cliente] --> REST (NestJS) --> SOAP (Laravel) --> MongoDB
                                 |                |
                                 └--> Mailpit <----┘
```

## Flujo principal

1. **Registro**: el cliente llama `POST /api/v1/clients/register`. El REST valida el payload, forwardea al SOAP y responde con la misma estructura (`success`, `cod_error`, `message_error`, `data`). Si el SOAP falla, el REST encapsula el error en un `BadGatewayException` con información estandarizada.
2. **Recarga**: `POST /api/v1/wallet/recharge` crea una transacción `deposit`. El SOAP usa optimistic locking en `wallets.version` para evitar condiciones de carrera.
3. **Pago**: `POST /api/v1/wallet/pay` verifica saldo, genera un token de 6 dígitos y crea una `payment_session`. El token se envía por correo (Mailpit) y solo se loguea un `token_preview`.
4. **Confirmación**: `POST /api/v1/wallet/confirm` valida token, intentos y expiración (30 min). Si todo es correcto, crea una transacción `purchase` y descuenta el saldo.
5. **Consulta de saldo**: `GET /api/v1/wallet/balance` consulta `Client` + `Wallet` vía SOAP para mantener una única fuente de verdad.

## Seguridad y confiabilidad

- **API Key**: todos los endpoints REST (excepto `/health`) exigen el header `x-api-key`.
- **Rate limiting**: configurable vía `THROTTLE_TTL_SECONDS` y `THROTTLE_LIMIT`.
- **Timeouts SOAP**: la capa REST corta la llamada si el SOAP tarda más de `SOAP_TIMEOUT_MS` y responde con `cod_error = SOAP_TIMEOUT`.
- **Logging**: se evita exponer tokens o mensajes internos. El REST registra fallos de integración; el SOAP añade `session_id`, `document` y códigos de error para seguimiento.
- **Health checks**: `/api/v1/health` (REST) y `/health` (SOAP) permiten montar monitoreo básico.

## Componentes

| Componente | Descripción |
| --- | --- |
| `rest-service` | NestJS + Swagger, pipes estrictos, guard de API Key, rate limiting, timeout para SOAP y documentación centralizada. |
| `soap-service` | Laravel + MongoDB, implementa la lógica de negocio, envía correos y expone el WSDL autogenerado. |
| `MongoDB` | Almacena clientes, billeteras, sesiones y transacciones. |
| `Mailpit` | SMTP de pruebas para visualizar tokens y depurar correos. |

## Ideas futuras

- Pruebas automatizadas: e2e en Nest (mock SOAP) y Feature en Laravel (seeders Mongo).
- Pipelines CI/CD con lint + pruebas.
- Observabilidad: métricas Prometheus y tracing distribuido (OpenTelemetry).
- Reemplazar floats por Decimal128 en Mongo para evitar cualquier pérdida de precisión.
