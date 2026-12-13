#!/bin/sh
# NODO 1 - CLIENTE: inserta la URL del SERVIDOR (NODO 2) en index.html al iniciar
set -e
SERVER_URL="${SERVER_URL:-/api}"
SERVER_NODE="${SERVER_NODE:-http://172.28.0.20}"
# IP de este contenedor (NODO 1) en la red interna
CLIENT_NODE="$(hostname -i | awk '{print $1}')"
sed -e "s|SERVER_IP_PLACEHOLDER|${SERVER_URL}|g" \
    -e "s|SERVER_NODE_PLACEHOLDER|${SERVER_NODE}|g" \
    -e "s|CLIENT_NODE_PLACEHOLDER|${CLIENT_NODE}|g" \
    /opt/cliente/index.html > /usr/share/nginx/html/index.html
echo "CLIENTE configurado para usar el SERVIDOR en: ${SERVER_URL}"
