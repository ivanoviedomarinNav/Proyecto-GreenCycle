#!/bin/sh

# ============================================
# 1. CONFIGURACIÓN INICIAL Y SEGURIDAD
# ============================================
set -eu  # Salir si falla un comando (e) o si se usa variable indefinida (u)

cd /app

# ============================================
# 2. VARIABLES DE ENTORNO
# ============================================
echo "Preparing Laravel production environment..."

# Si Render define la URL externa, la usamos como APP_URL y ASSET_URL
if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
    export ASSET_URL="${ASSET_URL:-$RENDER_EXTERNAL_URL}"
fi

# ============================================
# 3. PERMISOS Y ESTRUCTURA DE DIRECTORIOS
# ============================================
# Crear los directorios necesarios para Laravel
mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Asignar propietario y permisos recursivos
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# ============================================
# 4. COMANDOS DE ARTISAN (LARAVEL)
# ============================================
echo "Discovering Laravel packages..."
php artisan package:discover --ansi

echo "Running database migrations..."
php artisan migrate --force

# Catálogo de la tienda y cuentas demo. Los seeders son idempotentes (updateOrCreate):
# ejecutarlos en cada arranque no duplica datos. Se puede desactivar con SEED_ON_START=false.
if [ "${SEED_ON_START:-true}" = "true" ]; then
    echo "Seeding catalog and demo data..."
    php artisan db:seed --force
fi

echo "Optimizing Laravel..."
php artisan optimize

# ============================================
# 5. PROGRAMADOR DE TAREAS (RIEGO AUTOMÁTICO)
# ============================================
# Ejecuta `trees:auto-care` cada minuto en segundo plano. Si el servicio se
# suspende (plan gratuito), el cálculo se pone al día en la siguiente ejecución
# o en la siguiente petición del usuario, porque es idempotente.
echo "Starting Laravel scheduler..."
php artisan schedule:work &

# ============================================
# 6. INICIO DEL SERVIDOR FRANKENPHP
# ============================================
echo "Starting FrankenPHP on port ${PORT:-10000}..."

# exec reemplaza el shell actual por FrankenPHP (mejor para señales y PID 1)
exec frankenphp run \
    --config /etc/caddy/Caddyfile \
    --adapter caddyfile

# Qué realiza este script:
# 1. Se ubica en /app.
# 2. Obtiene la URL pública creada automáticamente por Render.
# 3. Configura APP_URL y ASSET_URL.
# 4. Prepara las carpetas escribibles.
# 5. Ejecuta el descubrimiento de paquetes.
# 6. Ejecuta las migraciones y los seeders idempotentes en Neon production.
# 7. Optimiza configuración, rutas, eventos y vistas.
# 8. Inicia el programador de tareas (schedule:work) en segundo plano.
# 9. Inicia FrankenPHP.