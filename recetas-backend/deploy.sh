#!/bin/bash
# Despliega los cambios del backend en producción
# Ejecutar en el servidor, dentro de la carpeta del backend:
# ./deploy.sh
#
# Qué hace:
#   1. Trae los cambios de git (sólo si se pueden aplicar sin mezclar).
#   2. Si ha cambiado composer.lock, instala las dependencias de producción.
#   3. Ejecuta las migraciones pendientes (si no hay ninguna, no hace nada).
#   4. Limpia las cachés de Laravel
#
# El frontend no se despliega desde aquí: Vercel lo publica al hacer push

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

log() {
    echo "[deploy] $1"
}

cd "$APP_DIR"

COMMIT_ANTES="$(git rev-parse HEAD)"

log "Trayendo cambios de git..."
git pull --ff-only

if [ "$(git rev-parse HEAD)" = "$COMMIT_ANTES" ]; then
  log "No había cambios nuevos en git."
fi

if git diff --quiet "$COMMIT_ANTES" HEAD -- composer.lock; then
  log "composer.lock no ha cambiado: no hace falta instalar dependencias."
else
  log "composer.lock ha cambiado: instalando dependencias de producción..."
  composer install --no-dev --optimize-autoloader
fi

log "Ejecutando migraciones pendientes..."
php artisan migrate --force

log "Limpiando cachés de Laravel..."
php artisan optimize:clear

log "Despliegue completado."


