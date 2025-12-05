# Scripts del Proyecto - Guía Completa

## ✅ Scripts Funcionando 100%

Todos los comandos npm funcionan correctamente con **Docker y Podman**.

### 🚀 Servicios

```bash
npm run dev          # Levantar servicios en modo desarrollo
npm run prod         # Levantar en producción
npm run stop         # Detener todos los servicios
npm run restart      # Reiniciar todos los servicios
npm run clean        # Limpiar contenedores y volúmenes
npm run rebuild      # Reconstruir imágenes desde cero
```

### 📊 Logs

```bash
npm run logs         # Ver logs de todos los servicios
npm run logs:rest    # Ver logs del REST service
npm run logs:soap    # Ver logs del SOAP service
npm run logs:db      # Ver logs de MongoDB
```

### 🔄 Reiniciar Servicios Específicos

```bash
npm run restart:rest    # Reiniciar solo REST service
npm run restart:soap    # Reiniciar solo SOAP service
```

### 🧪 Testing

```bash
npm run test:all     # Ejecutar todos los tests (46/46) ✅
npm run test:soap    # Tests SOAP (27/27) ✅
npm run test:rest    # Tests REST (19/19) ✅
```

### 🌱 Seeders

```bash
npm run seed         # Poblar BD con datos demo
npm run seed:clean   # Limpiar BD y repoblar
```

### ⚙️ Setup

```bash
npm run setup        # Copiar archivos .env.example a .env
```

---

## 🛠️ Scripts Internos

### `scripts/compose.sh`
Wrapper universal para docker-compose/podman-compose.
- Detecta automáticamente qué herramienta usar
- Funciona con: up, down, build, logs (general)

## 🐛 Troubleshooting

### Error: "No running container found"
```bash
# Verifica que los servicios estén corriendo
npm run dev

# O verifica manualmente
podman ps
# o
docker ps
```

### Error: "Permission denied"
```bash
# Da permisos a los scripts
chmod +x scripts/*.sh
```

### Scripts no encuentran contenedores
Los scripts buscan contenedores por nombre parcial:
- "soap" encuentra "payment_platform_test_soap-service_1"
- "rest" encuentra "payment_platform_test_rest-service_1"

Si tienes nombres diferentes, los scripts mostrarán los contenedores disponibles.

---

## 🎯 Ejemplos de Uso

### Desarrollo típico
```bash
# 1. Levantar servicios
npm run dev

# 2. En otra terminal, ver logs
npm run logs:soap

# 3. Ejecutar tests
npm run test:all

# 4. Si algo falla, reiniciar servicio
npm run restart:soap
```

### Debugging
```bash
# Ver logs en tiempo real
npm run logs:soap

# Reiniciar servicio problemático
npm run restart:rest

# Limpiar y empezar de cero
npm run clean
npm run dev
```
