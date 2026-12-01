#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Ajustar puerto dinámico de Railway en Apache
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Asegurar permisos sobre volumen persistente de Railway si está montado
if [ -n "${RAILWAY_VOLUME_MOUNT_PATH:-}" ]; then
    mkdir -p "${RAILWAY_VOLUME_MOUNT_PATH}"
    chown -R www-data:www-data "${RAILWAY_VOLUME_MOUNT_PATH}"
fi

mkdir -p /var/www/html/database
chown -R www-data:www-data /var/www/html/database

# Inicializar base de datos y migraciones de forma idempotente (como www-data)
su -s /bin/bash www-data -c "php /var/www/html/db_init.php && php /var/www/html/migrate_v2.php && php /var/www/html/migrate_v3.php"

exec apache2-foreground
