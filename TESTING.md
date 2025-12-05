# Testing Guide - Payment Platform

Guía para ejecutar los tests del proyecto en el entorno Docker.

## 📋 Requisitos Previos

Los tests se ejecutan **dentro de los contenedores Docker**, por lo que primero debes tener los servicios corriendo.

## 🚀 Inicio Rápido

```bash
# 1. Levantar los servicios
docker compose up -d

# 2. Ejecutar todos los tests
npm run test:all

# 3. Poblar base de datos con datos demo
npm run seed
```

---

## 🧪 Comandos de Testing

### Ejecutar Todos los Tests

```bash
npm run test:all
```

Esto ejecutará:
1. Tests SOAP (Laravel) primero
2. Tests REST (NestJS) después

### Tests Individuales

```bash
# Solo tests SOAP
npm run test:soap

# Solo tests REST
npm run test:rest
```

### Tests Específicos

```bash
# SOAP: Un archivo específico
docker compose exec soap-service php artisan test --filter WalletServiceTest

# SOAP: Un test case específico
docker compose exec soap-service php artisan test --filter it_registers_a_client_successfully

# REST: Modo watch (para desarrollo)
docker compose exec rest-service pnpm run test:e2e --watch
```

---

## 🌱 Seeders

### Poblar Base de Datos

```bash
# Ejecutar seeder
npm run seed

# Limpiar y recrear base de datos + seed
npm run seed:clean
```

### Clientes Demo Creados

| Nombre | Documento | Celular | Balance | Email |
|--------|-----------|---------|---------|-------|
| María García | 111111111 | 3001111111 | $0 | maria.garcia@demo.com |
| Carlos Rodríguez | 222222222 | 3002222222 | $50,000 | carlos.rodriguez@demo.com |
| Ana Martínez | 333333333 | 3003333333 | $125,000 | ana.martinez@demo.com |
| Luis Fernández | 444444444 | 3004444444 | $500,000 | luis.fernandez@demo.com |
| Laura Sánchez | 555555555 | 3005555555 | $880,000 | laura.sanchez@demo.com |

**Nota**: Ana Martínez tiene una sesión de pago pendiente con token `123456` para testing.

---

## 🔧 Troubleshooting

### Error: "Cannot connect to SOAP service"

**Problema**: Los contenedores no están corriendo.

**Solución**:
```bash
# Verificar estado de contenedores
docker compose ps

# Si no están corriendo, levantarlos
docker compose up -d

# Verificar logs si hay problemas
docker compose logs soap-service
docker compose logs rest-service
```

### Error: "MongoDB connection refused"

**Problema**: MongoDB no está listo.

**Solución**:
```bash
# Reiniciar servicios
docker compose restart

# O esperar unos segundos y reintentar
sleep 10 && npm run test:all
```

### Tests REST fallan con 502 Bad Gateway

**Problema**: El servicio SOAP no está accesible desde el contenedor REST.

**Solución**:
```bash
# Verificar conectividad entre contenedores
docker compose exec rest-service ping -c 3 soap-service

# Si falla, recrear red de Docker
docker compose down
docker compose up -d
```

### Tests SOAP fallan con errores de Base de Datos

**Problema**: Base de datos de testing no configurada correctamente.

**Solución**:
```bash
# Verificar que MongoDB funcione
docker compose exec mongodb mongosh --eval "db.version()"

# Limpiar colecciones de testing
docker compose exec soap-service php artisan migrate:fresh
```

### Error: "command not found: docker"

**Problema**: Estás usando Podman en lugar de Docker.

**Solución**:
```bash
# Opción 1: Crear alias
alias docker=podman
alias docker-compose='podman-compose'

# Opción 2: Usar podman directamente
podman-compose exec soap-service php artisan test
```

---

## 📊 Cobertura de Tests

### SOAP Service (25 tests)

- ✅ **WalletServiceTest** (6 tests)
  - Registro de clientes
  - Validación de duplicados
  - Creación automática de billetera

- ✅ **RechargeWalletTest** (6 tests)
  - Recarga exitosa
  - Validaciones de cliente
  - Acumulación de balance

- ✅ **PaymentFlowTest** (8 tests)
  - Inicio de pago
  - Confirmación con token
  - Expiración de sesión
  - Prevención de double-spending

- ✅ **BalanceTest** (5 tests)
  - Consulta de saldo
  - Validación de credenciales

### REST Service (19 tests)

- ✅ **API Key validation** (3 tests)
- ✅ **DTO Validations** (6 tests)
- ✅ **Complete payment flow** (7 tests)
- ✅ **Error handling** (2 tests)
- ✅ **Rate limiting** (1 test)

---

## 🐛 Debugging Tests

### Ver salida detallada

```bash
# SOAP: Verbose mode
docker compose exec soap-service php artisan test --verbose

# REST: Debug mode
docker compose exec rest-service pnpm run test:e2e --verbose
```

### Ejecutar con breakpoints

```bash
# Para debugging interactivo, necesitas attachar al contenedor
docker compose exec -it rest-service sh

# Dentro del contenedor:
cd /app
pnpm run test:e2e --detectOpenHandles
```

---

## 📝 Flujo de Desarrollo con Tests

### Workflow Recomendado

```bash
# 1. Levantar servicios
docker compose up -d

# 2. Hacer cambios en el código
# (los cambios se reflejan automáticamente con hot-reload)

# 3. Ejecutar tests relevantes
npm run test:soap  # Si modificaste SOAP
npm run test:rest  # Si modificaste REST

# 4. Si necesitas datos frescos
npm run seed

# 5. Antes de commit
npm run test:all
```

### Continuous Testing

```bash
# Mantener tests corriendo en una terminal
docker compose exec rest-service pnpm run test:e2e --watchAll

# En otra terminal, hacer cambios
# Los tests se ejecutarán automáticamente
```

---

## 🔄 CI/CD

Para CI/CD, puedes usar estos comandos:

```bash
# En tu pipeline CI/CD
docker compose up -d --wait
npm run test:all
docker compose down
```

Ejemplo para GitHub Actions:

```yaml
- name: Run Tests
  run: |
    docker compose up -d --wait
    npm run test:all
    docker compose down
```

---

## 📞 Ayuda

Si los tests continúan fallando:

1. Verifica que todos los contenedores estén corriendo: `docker compose ps`
2. Revisa logs de errores: `docker compose logs`
3. Limpia y recrea todo: `docker compose down -v && docker compose up --build`
4. Verifica las variables de entorno en `.env` files

Para más ayuda, consulta:
- [DOCKER.md](../DOCKER.md) - Guía completa de Docker
- [API.md](../API.md) - Documentación de la API
- [README.md](../README.md) - Documentación principal
