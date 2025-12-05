#!/bin/bash
# Universal Docker/Podman compose wrapper
# Detecta automáticamente qué herramienta usar

# Detectar qué compose está disponible
if command -v podman-compose &> /dev/null; then
    COMPOSE="podman-compose"
elif command -v docker &> /dev/null && docker compose version &> /dev/null 2>&1; then
    COMPOSE="docker compose"
elif command -v docker-compose &> /dev/null; then
    COMPOSE="docker-compose"
else
    echo "❌ Error: Ni Docker Compose ni Podman Compose están instalados"
    echo "💡 Instala uno de estos:"
    echo "   - Docker: https://docs.docker.com/get-docker/"
    echo "   - Podman: https://podman.io/getting-started/installation"
    exit 1
fi

# Ejecutar comando con la herramienta detectada
echo "🐋 Usando: $COMPOSE"
$COMPOSE "$@"
