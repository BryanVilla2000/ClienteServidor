#!/bin/bash

# Script para desplegar el CLIENTE en NODO 1
# Este script prepara los archivos del cliente para ser servidos desde un servidor web

set -e

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Despliegue CLIENTE - NODO 1${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Variables configurables
CLIENTE_DIR="/var/www/gimnasio/cliente"
SERVER_IP="${1:-192.168.1.20}"  # IP del servidor por defecto

echo -e "${YELLOW}Configurando CLIENTE para comunicarse con SERVIDOR en: $SERVER_IP${NC}"
echo ""

# Detectar usuario del servidor web según el sistema operativo
if [[ "$OSTYPE" == "darwin"* ]]; then
    # macOS
    WEB_USER="_www"
    WEB_GROUP="_www"
    USE_SUDO="sudo"
elif [ -f /etc/debian_version ]; then
    # Debian/Ubuntu
    WEB_USER="www-data"
    WEB_GROUP="www-data"
    USE_SUDO="sudo"
elif [ -f /etc/redhat-release ]; then
    # CentOS/RHEL
    WEB_USER="apache"
    WEB_GROUP="apache"
    USE_SUDO="sudo"
else
    # Por defecto, usar usuario actual
    WEB_USER=$(whoami)
    WEB_GROUP=$(whoami)
    USE_SUDO=""
fi

# Crear estructura de directorios
echo -e "${YELLOW}[1/5] Creando estructura de directorios...${NC}"
if [ -n "$USE_SUDO" ]; then
    sudo mkdir -p "$CLIENTE_DIR/public"
    sudo mkdir -p "$CLIENTE_DIR/public/assets/css"
    sudo mkdir -p "$CLIENTE_DIR/public/assets/js"
else
    mkdir -p "$CLIENTE_DIR/public"
    mkdir -p "$CLIENTE_DIR/public/assets/css"
    mkdir -p "$CLIENTE_DIR/public/assets/js"
fi
echo -e "${GREEN}✅ Directorios creados${NC}"

# Copiar archivos estáticos
echo -e "${YELLOW}[2/5] Copiando archivos estáticos...${NC}"
if [ -d "public/assets" ]; then
    if [ -n "$USE_SUDO" ]; then
        sudo cp -r public/assets/* "$CLIENTE_DIR/public/assets/"
    else
        cp -r public/assets/* "$CLIENTE_DIR/public/assets/"
    fi
    echo -e "${GREEN}✅ Assets copiados${NC}"
else
    echo -e "${RED}❌ No se encontró public/assets${NC}"
    exit 1
fi

# Crear archivo HTML del cliente
echo -e "${YELLOW}[3/5] Copiando archivo HTML del cliente...${NC}"
if [ ! -f "cliente/public/index.html" ]; then
    echo -e "${RED}❌ No se encontró cliente/public/index.html${NC}"
    exit 1
fi

# Reemplazar placeholder con IP del servidor
if [ -n "$USE_SUDO" ]; then
    sed -e "s|SERVER_IP_PLACEHOLDER|http://$SERVER_IP|g" -e "s|SERVER_NODE_PLACEHOLDER|http://$SERVER_IP|g" cliente/public/index.html | sudo tee "$CLIENTE_DIR/public/index.html" > /dev/null
else
    sed -e "s|SERVER_IP_PLACEHOLDER|http://$SERVER_IP|g" -e "s|SERVER_NODE_PLACEHOLDER|http://$SERVER_IP|g" cliente/public/index.html > "$CLIENTE_DIR/public/index.html"
fi
echo -e "${GREEN}✅ Archivo HTML creado${NC}"

# Copiar JavaScript del cliente
echo -e "${YELLOW}[4/5] Copiando JavaScript del cliente...${NC}"
if [ -n "$USE_SUDO" ]; then
    sudo cp cliente/public/assets/js/client.js "$CLIENTE_DIR/public/assets/js/client.js"
else
    cp cliente/public/assets/js/client.js "$CLIENTE_DIR/public/assets/js/client.js"
fi
echo -e "${GREEN}✅ JavaScript del cliente creado${NC}"

# Configurar permisos
echo -e "${YELLOW}[5/5] Configurando permisos...${NC}"

# Verificar si el usuario existe antes de cambiar ownership
if id "$WEB_USER" &>/dev/null 2>&1; then
    if [ -n "$USE_SUDO" ]; then
        sudo chown -R "$WEB_USER:$WEB_GROUP" "$CLIENTE_DIR"
        sudo chmod -R 755 "$CLIENTE_DIR"
    else
        chown -R "$WEB_USER:$WEB_GROUP" "$CLIENTE_DIR" 2>/dev/null || true
        chmod -R 755 "$CLIENTE_DIR"
    fi
    echo -e "${GREEN}✅ Permisos configurados (usuario: $WEB_USER)${NC}"
else
    # Si no existe, usar usuario actual
    CURRENT_USER=$(whoami)
    if [ -n "$USE_SUDO" ]; then
        sudo chown -R "$CURRENT_USER:$CURRENT_USER" "$CLIENTE_DIR"
        sudo chmod -R 755 "$CLIENTE_DIR"
    else
        chmod -R 755 "$CLIENTE_DIR"
    fi
    echo -e "${YELLOW}⚠️  Usuario $WEB_USER no encontrado, usando usuario actual ($CURRENT_USER)${NC}"
fi
echo -e "${GREEN}✅ Permisos configurados${NC}"

echo ""
echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}  Cliente desplegado exitosamente${NC}"
echo -e "${GREEN}========================================${NC}"
echo ""
echo -e "${BLUE}Próximos pasos:${NC}"
echo -e "1. Configura Nginx/Apache para servir desde: $CLIENTE_DIR/public"
echo -e "2. Configura CORS para permitir comunicación con: $SERVER_IP"
echo -e "3. Reinicia el servidor web"
echo ""

