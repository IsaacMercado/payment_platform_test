# Payment Platform - Prueba Técnica ePayco

Sistema de billetera virtual con arquitectura de microservicios.

## 🏗️ Arquitectura

Este proyecto implementa una billetera virtual usando dos microservicios:

### 1. SOAP Service (Laravel)
- **Tecnología**: Laravel con soporte SOAP nativo
- **Base de datos**: MongoDB
- **Responsabilidad**: Único servicio con acceso directo a la base de datos
- **Puerto**: 8000

### 2. REST Service (NestJS)
- **Tecnología**: NestJS con Express
- **Responsabilidad**: API REST que actúa como puente entre clientes y el servicio SOAP
- **Puerto**: 3000

## 📁 Estructura del Proyecto

```
payment_platform_test/
├── soap-service/          # Servicio SOAP en Laravel
├── rest-service/          # Servicio REST en NestJS
├── docker-compose.yml     # Orquestación de servicios
├── REQUERIMENTS.md        # Requerimientos de la prueba técnica
└── README.md             # Este archivo
```

## 🚀 Funcionalidades

- ✅ Registro de clientes
- ✅ Recarga de billetera
- ✅ Realizar pagos con confirmación por token
- ✅ Confirmar pagos
- ✅ Consultar saldo

## 🛠️ Tecnologías

- **Backend SOAP**: Laravel 11
- **Backend REST**: NestJS 10
- **Base de Datos**: MongoDB
- **Contenedores**: Docker & Docker Compose

## 📦 Instalación

### Prerrequisitos
- PHP >= 8.2
- Composer
- Node.js >= 18
- pnpm
- Docker & Docker Compose (opcional)

### Configuración

#### SOAP Service
```bash
cd soap-service
composer install
cp .env.example .env
php artisan key:generate
```

#### REST Service
```bash
cd rest-service
pnpm install
cp .env.example .env
```

## 🏃 Ejecución

### Con Docker Compose (Recomendado)
```bash
docker-compose up -d
```

### Manual

#### SOAP Service
```bash
cd soap-service
php artisan serve
```

#### REST Service
```bash
cd rest-service
pnpm run start:dev
```

## 📝 API Endpoints

### REST Service (http://localhost:3000)
- `POST /clients/register` - Registrar cliente
- `POST /wallet/recharge` - Recargar billetera
- `POST /wallet/pay` - Iniciar pago
- `POST /wallet/confirm-payment` - Confirmar pago
- `GET /wallet/balance` - Consultar saldo

### SOAP Service (http://localhost:8000/soap)
- WSDL disponible en: `http://localhost:8000/soap?wsdl`

## 🧪 Testing

Puedes probar los endpoints usando:
- Postman
- cURL
- Insomnia

## 👤 Autor

Isaac - Prueba técnica para ePayco

## 📄 Licencia

Este proyecto es parte de una prueba técnica.
