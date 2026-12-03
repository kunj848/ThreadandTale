#!/bin/sh
set -e

ROLE="${APP_ROLE:-client}"
LISTEN_PORT="${PORT:-80}"

# Ensure storage and upload paths exist and remain writable by Apache
mkdir -p \
    /var/www/html/storage/logs/ratelimits \
    /var/www/html/storage/mail_queue \
    /var/www/html/storage/reports \
    /var/www/html/assets/uploads/products \
    /var/www/html/assets/uploads/invoices \
    /var/www/html/assets/images/categories

chown -R www-data:www-data /var/www/html/storage /var/www/html/assets/uploads /var/www/html/assets/images/categories 2>/dev/null || true
chmod -R 775 /var/www/html/storage /var/www/html/assets/uploads 2>/dev/null || true

# Configure dedicated Apache VirtualHost per service role without exposing credentials
if [ "$ROLE" = "admin" ]; then
    cp /etc/apache2/sites-available/vhost-admin.conf /etc/apache2/sites-available/000-default.conf
else
    cp /etc/apache2/sites-available/vhost-client.conf /etc/apache2/sites-available/000-default.conf
fi

# Adjust listen port cleanly if overridden via PORT environment variable
if [ "$LISTEN_PORT" != "80" ]; then
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf
    printf "Listen %s\n" "$LISTEN_PORT" > /etc/apache2/ports.conf
else
    printf "Listen 80\n" > /etc/apache2/ports.conf
fi

exec apache2-foreground
