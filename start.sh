#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Garantizar un único MPM (prefork) para evitar error AH00534 en Apache
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Ajustar puerto dinámico de Railway en Apache (idempotente ante reinicios)
sed -i -E "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Asegurar directorios de base de datos
if [ -n "${RAILWAY_VOLUME_MOUNT_PATH:-}" ]; then
    mkdir -p "${RAILWAY_VOLUME_MOUNT_PATH}"
fi
mkdir -p /var/www/html/database

# Inicializar base de datos y migraciones conservando todas las variables de entorno
php /var/www/html/db_init.php
php /var/www/html/migrate_v2.php
php /var/www/html/migrate_v3.php
php /var/www/html/migrate_v4.php
php /var/www/html/migrate_v5_clean_test_asistencias.php

# Dar permisos de escritura a Apache (www-data) sobre la BD y el volumen
chown -R www-data:www-data /var/www/html/database
if [ -n "${RAILWAY_VOLUME_MOUNT_PATH:-}" ]; then
    chown -R www-data:www-data "${RAILWAY_VOLUME_MOUNT_PATH}"
fi

exec apache2-foreground
