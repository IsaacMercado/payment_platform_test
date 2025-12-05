# API Documentation - Payment Platform

Documentación completa de la API REST, códigos de error, versionado y flujos de uso.

## 📌 Información General

**Base URL**: `http://localhost:3000/api/v1`  
**Versión actual**: `v1`  
**Autenticación**: API Key via header `x-api-key`  
**Formato**: JSON  
**Charset**: UTF-8

---

## 🔐 Autenticación

Todos los endpoints (excepto `/health`) requieren el header:

```
x-api-key: your-api-key-here
```

Configurar el API Key en `rest-service/.env`:
```env
REST_API_KEY=your-secure-api-key
```

**Ejemplo con cURL**:
```bash
curl -H "x-api-key: your-api-key" \
     -H "Content-Type: application/json" \
     http://localhost:3000/api/v1/wallet/balance?document=123456789&cellphone=3001234567
```

---

## 📋 Códigos de Error

Todos los errores siguen la estructura:

```json
{
  "success": false,
  "cod_error": "ERROR_CODE",
  "message_error": "Descripción del error",
  "data": {}
}
```

### Códigos de Error Comunes

| Código | Descripción | HTTP Status |
|--------|-------------|-------------|
| `00` | Operación exitosa | 200 |
| `VALIDATION_ERROR` | Datos inválidos en la request | 400 |
| `CLIENT_NOT_FOUND` | Cliente no encontrado | 404 |
| `CLIENT_ALREADY_EXISTS` | Cliente ya registrado | 409 |
| `WALLET_NOT_FOUND` | Billetera no encontrada | 404 |
| `INSUFFICIENT_BALANCE` | Saldo insuficiente | 400 |
| `SESSION_NOT_FOUND` | Sesión de pago no encontrada | 404 |
| `SESSION_EXPIRED` | Sesión de pago expirada | 400 |
| `INVALID_TOKEN` | Token de confirmación inválido | 400 |
| `MAX_ATTEMPTS_EXCEEDED` | Máximo de intentos excedido | 400 |
| `SOAP_COMM_ERROR` | Error de comunicación con SOAP | 502 |
| `SOAP_TIMEOUT` | SOAP tardó demasiado en responder | 504 |
| `SOAP_FAULT` | Error interno del servicio SOAP | 502 |
| `UNAUTHORIZED` | API Key inválida o faltante | 401 |
| `TOO_MANY_REQUESTS` | Rate limit excedido | 429 |

### Ejemplos de Respuestas de Error

#### Validación fallida

```json
{
  "success": false,
  "cod_error": "VALIDATION_ERROR",
  "message_error": "Validation failed",
  "data": {
    "errors": [
      "Document must be at least 6 digits",
      "Cellphone must be exactly 10 numeric digits"
    ]
  }
}
```

#### Saldo insuficiente

```json
{
  "success": false,
  "cod_error": "INSUFFICIENT_BALANCE",
  "message_error": "Saldo insuficiente para realizar la compra",
  "data": {
    "required": 50000,
    "available": 30000
  }
}
```

#### Token inválido

```json
{
  "success": false,
  "cod_error": "INVALID_TOKEN",
  "message_error": "El token ingresado no es válido",
  "data": {
    "attempts_remaining": 2
  }
}
```

---

## 📖 Flujos de Uso

### Flujo Completo: Nueva Compra

#### 1. Registrar Cliente

```bash
POST /api/v1/clients/register
```

**Request**:
```json
{
  "document": "123456789",
  "name": "Juan Perez",
  "email": "juan.perez@example.com",
  "cellphone": "3001234567"
}
```

**Response** (success):
```json
{
  "success": true,
  "cod_error": "00",
  "message_error": "Cliente registrado exitosamente",
  "data": {
    "client_id": "507f1f77bcf86cd799439011",
    "document": "123456789",
    "name": "Juan Perez",
    "email": "juan.perez@example.com",
    "cellphone": "3001234567",
    "wallet_balance": 0,
    "created_at": "2024-12-04T20:00:00.000Z"
  }
}
```

---

#### 2. Recargar Billetera

```bash
POST /api/v1/wallet/recharge
```

**Request**:
```json
{
  "document": "123456789",
  "cellphone": "3001234567",
  "value": 100000
}
```

**Response** (success):
```json
{
  "success": true,
  "cod_error": "00",
  "message_error": "Recarga realizada exitosamente",
  "data": {
    "transaction_id": "507f1f77bcf86cd799439012",
    "previous_balance": 0,
    "amount_added": 100000,
    "new_balance": 100000,
    "timestamp": "2024-12-04T20:05:00.000Z"
  }
}
```

---

#### 3. Iniciar Pago

```bash
POST /api/v1/wallet/pay
```

**Request**:
```json
{
  "document": "123456789",
  "amount": 50000,
  "description": "Compra de producto X"
}
```

**Response** (success):
```json
{
  "success": true,
  "cod_error": "00",
  "message_error": "Se ha enviado un token de confirmación a su correo electrónico",
  "data": {
    "session_id": "SES-20241204-ABC123XYZ",
    "amount": 50000,
    "email_sent_to": "juan.perez@example.com",
    "expires_at": "2024-12-04T20:35:00.000Z",
    "token_preview": "12****"
  }
}
```

> 📧 El token de 6 dígitos se envía al email del cliente. En desarrollo, revisar Mailpit en http://localhost:8025

---

#### 4. Confirmar Pago

```bash
POST /api/v1/wallet/confirm
```

**Request**:
```json
{
  "sessionId": "SES-20241204-ABC123XYZ",
  "token": "123456"
}
```

**Response** (success):
```json
{
  "success": true,
  "cod_error": "00",
  "message_error": "Pago confirmado exitosamente",
  "data": {
    "transaction_id": "507f1f77bcf86cd799439013",
    "session_id": "SES-20241204-ABC123XYZ",
    "amount_paid": 50000,
    "previous_balance": 100000,
    "new_balance": 50000,
    "confirmed_at": "2024-12-04T20:10:00.000Z"
  }
}
```

---

#### 5. Consultar Saldo

```bash
GET /api/v1/wallet/balance?document=123456789&cellphone=3001234567
```

**Response** (success):
```json
{
  "success": true,
  "cod_error": "00",
  "message_error": "Consulta exitosa",
  "data": {
    "client_id": "507f1f77bcf86cd799439011",
    "document": "123456789",
    "name": "Juan Perez",
    "balance": 50000,
    "currency": "USD",
    "last_updated": "2024-12-04T20:10:00.000Z"
  }
}
```

---

## 🔄 Versionado de API

### Estrategia

La API sigue **Semantic Versioning** en el path (`/api/v1`, `/api/v2`, etc.):

- **Major version** (v1 → v2): Cambios que rompen compatibilidad
- **Minor version**: Nuevas funcionalidades backward-compatible
- **Patch version**: Bug fixes (no visible en URL)

### Política de Deprecación

1. **Anuncio**: 30 días antes de deprecar un endpoint/campo
2. **Warning headers**: Respuestas incluirán `Deprecation: true` y `Sunset: <fecha>`
3. **Maintenance**: Versiones anteriores se mantienen por 6 meses mínimo
4. **Breaking changes**: Solo en major versions

### Versiones Actuales

| Versión | Estado | Soporte hasta |
|---------|--------|---------------|
| v1      | ✅ Actual | Indefinido |

---

## 📊 Rate Limiting

**Configuración actual** (ajustable en `.env`):
- **Límite**: 30 requests
- **Ventana**: 60 segundos
- **Por**: IP address

**Headers de respuesta**:
```
X-RateLimit-Limit: 30
X-RateLimit-Remaining: 25
X-RateLimit-Reset: 1638640000
```

**Error cuando se excede**:
```json
{
  "success": false,
  "cod_error": "TOO_MANY_REQUESTS",
  "message_error": "Rate limit exceeded. Try again later.",
  "data": {
    "retry_after_seconds": 45
  }
}
```

---

## 🧪 Testing con Postman

Colección incluida: `wallet_SOAP.postman_collection.json`

**Configurar variables**:
- `base_url`: `http://localhost:3000/api/v1`
- `api_key`: Tu API Key del `.env`

**Tests incluidos**:
- ✅ Registro de cliente
- ✅ Recarga de billetera
- ✅ Flujo completo de pago
- ✅ Consulta de saldo
- ✅ Validación de errores

---

## 📱 Swagger UI

**URL**: http://localhost:3000/docs

**Características**:
- Documentación interactiva de todos los endpoints
- Botón "Authorize" para configurar API Key
- Botón "Try it out" para probar en vivo
- Ejemplos de requests y responses
- Validaciones documentadas

---

## 🛡️ Mejores Prácticas

### Para Clientes de la API

1. **Siempre validar** la propiedad `success` antes de procesar `data`
2. **Manejar rate limiting**: Implementar exponential backoff al recibir 429
3. **Timeouts**: Configurar timeout de al menos 10 segundos
4. **Retry logic**: Reintentar en errores 502/504 con delay
5. **Logs**: Guardar `cod_error` para debugging

### Ejemplo de Manejo de Errores

```javascript
async function makeApiCall(endpoint, data) {
  try {
    const response = await fetch(endpoint, {
      headers: {
        'x-api-key': API_KEY,
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(data)
    });
    
    const result = await response.json();
    
    if (!result.success) {
      // Manejar según cod_error
      switch(result.cod_error) {
        case 'INSUFFICIENT_BALANCE':
          alert('Saldo insuficiente');
          break;
        case 'SESSION_EXPIRED':
          alert('La sesión ha expirado, intenta nuevamente');
          break;
        default:
          alert(result.message_error);
      }
      return null;
    }
    
    return result.data;
  } catch (error) {
    console.error('API call failed:', error);
    return null;
  }
}
```
