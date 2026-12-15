#!/usr/bin/env bash
# Opcional: Ollama en el servidor (asistente de IA y búsqueda por significado). Solo CPU: no hay GPU real.
#   sudo bash instalar-ollama.sh
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecuta con sudo."; exit 1; }
AQUI="$(cd "$(dirname "$0")" && pwd)"

curl -fsSL https://ollama.com/install.sh | sh
mkdir -p /etc/systemd/system/ollama.service.d
install -m 644 "$AQUI/ollama-override.conf" /etc/systemd/system/ollama.service.d/override.conf
systemctl daemon-reload
systemctl enable --now ollama
systemctl restart ollama

ollama pull qwen3.5:4b   # chat del asistente
ollama pull bge-m3       # búsqueda por significado (~1,2 GB)

cat <<TXT

Ollama listo en 127.0.0.1:11434. Para activarlo, en /var/www/biblioteca/.env:
  ASISTENTE_SERVIDOR=true
  BUSQUEDA_SEMANTICA=true
  IA_MODELO_EMBEDDINGS=bge-m3
y ejecuta como www-data:  php artisan config:cache && php artisan busqueda:vectorizar
(haz antes un respaldo: php artisan mongo:respaldar)
TXT
