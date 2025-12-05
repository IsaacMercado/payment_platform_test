# Docker Guide - Payment Platform

Guía completa para ejecutar el proyecto con Docker Compose.

## 📦 Archivos Disponibles

### `docker-compose.yml` - Producción

**Cuándo usar**: Despliegue en producción o staging

**Características**:
- Builds optimizados sin volúmenes de desarrollo
- Sin hot-reload (cambios requieren rebuild)
- Menor overhead de I/O
- Configurado para estabilidad

**Uso**:
```bash
docker compose up --build
```

---

### `docker-compose.dev.yml` - Desarrollo

**Cuándo usar**: Desarrollo local

**Características**:
- ✅ Hot-reload activado (cambios reflejan automáticamente)
- ✅ Volúmenes para edición en tiempo real
- ✅ Mailpit incluido para testing de emails
- ✅ Logs más verbosos

**Uso**:
```bash
docker compose -f docker-compose.dev.yml up
```

---

## 🚀 Comandos Útiles

### Iniciar Servicios

```bash
# Desarrollo (recomendado para trabajar en el código)
docker compose -f docker-compose.dev.yml up

# Producción
docker compose up --build

# En background (detached)
docker compose up -d
```

### Ver Logs

```bash
# Todos los servicios
docker compose logs -f

# Solo un servicio específico
docker compose logs -f rest-service
docker compose logs -f soap-service
docker compose logs -f mongodb
```

### Reiniciar Servicios

```bash
# Reiniciar todos
docker compose restart

# Reiniciar solo uno
docker compose restart rest-service
```

### Detener y Limpiar

```bash
# Detener servicios (preserva volúmenes)
docker compose down

# Detener y eliminar volúmenes (limpieza completa)
docker compose down -v

# Eliminar también imágenes
docker compose down --rmi all
```

### Rebuild

```bash
# Forzar rebuild de imágenes
docker compose up --build

# Rebuild sin caché (limpieza total)
docker compose build --no-cache
docker compose up
```

---

## 🔍 Debugging

### Ejecutar Comandos Dentro de Contenedores

```bash
# Acceder a shell en REST service
docker compose exec rest-service sh

# Acceder a shell en SOAP service
docker compose exec soap-service bash

# Ejecutar comando específico
docker compose exec soap-service php artisan migrate
docker compose exec mongodb mongosh
```

### Verificar Estado de Servicios

```bash
# Ver todos los contenedores
docker compose ps

# Ver uso de recursos
docker stats

# Inspeccionar red
docker network inspect payment_platform_test_default
```

### Problemas Comunes

#### Puerto ya en uso

```bash
# Error: "port is already allocated"
# Solución: Cambiar puerto en docker-compose.yml

# O matar proceso que usa el puerto:
lsof -ti:3000 | xargs kill -9  # REST
lsof -ti:8000 | xargs kill -9  # SOAP
```

#### Volúmenes corruptos

```bash
# Limpiar volúmenes y reiniciar
docker compose down -v
docker compose up --build
```

#### Imagen corrupta

```bash
# Rebuild sin caché
docker compose build --no-cache
docker compose up
```

---

## 📊 Puertos Expuestos

| Servicio | Puerto | URL |
|----------|--------|-----|
| REST API | 3000 | http://localhost:3000 |
| SOAP Service | 8000 | http://localhost:8000 |
| MongoDB | 27017 | mongodb://localhost:27017 |
| Mailpit UI | 8025 | http://localhost:8025 |
| Mailpit SMTP | 1025 | smtp://localhost:1025 |

---

## 🛠️ Personalización

### Cambiar Versiones de Node/PHP

Editar `Dockerfile` en cada servicio:

```dockerfile
# rest-service/Dockerfile
FROM node:18-alpine  # Cambiar versión aquí

# soap-service/Dockerfile
FROM php:8.2-fpm     # Cambiar versión aquí
```

### Agregar Dependencias

**REST Service**:
```bash
# Dentro del contenedor
docker compose exec rest-service pnpm add nueva-dependencia

# O editar package.json y rebuild
docker compose up --build rest-service
```

**SOAP Service**:
```bash
# Dentro del contenedor
docker compose exec soap-service composer require paquete/nuevo

# O editar composer.json y rebuild
docker compose up --build soap-service
```

---

## 🔐 Producción

### Checklist

- [ ] Cambiar `REST_API_KEY` a valor seguro
- [ ] Cambiar `DB_PASSWORD` de MongoDB
- [ ] Configurar SMTP real (no Mailpit)
- [ ] Configurar `APP_DEBUG=false` en SOAP
- [ ] Configurar `NODE_ENV=production` en REST
- [ ] Verificar rate limiting apropiado
- [ ] Usar `docker-compose.yml` (no `.dev`)
- [ ] Configurar reverse proxy (nginx/traefik)
- [ ] Habilitar HTTPS

### Optimizaciones

```yaml
# docker-compose.yml
services:
  rest-service:
    restart: always
    deploy:
      resources:
        limits:
          cpus: '0.5'
          memory: 512M
```
