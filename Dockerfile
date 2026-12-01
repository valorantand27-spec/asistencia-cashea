FROM php:8.2-apache

# Instalar extensiones necesarias (calendar para cal_days_in_month, pdo_mysql opcional)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libsqlite3-dev \
    && docker-php-ext-install calendar pdo_mysql \
    && a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configurar Apache para permitir .htaccess y ocultar archivos sensibles
RUN printf 'ServerName localhost\n<Directory /var/www/html>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/asistencia-security.conf \
    && a2enconf asistencia-security

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/database \
    && sed -i 's/\r$//' /var/www/html/start.sh \
    && chown -R www-data:www-data /var/www/html \
    && chmod +x /var/www/html/start.sh

EXPOSE 8080

CMD ["/var/www/html/start.sh"]
