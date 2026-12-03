# ==============================================================================
# Thread & Tale — Unified PHP 8.2 Apache Image (Client & Admin Docker Services)
# Base: Local verified s_website-web:latest (PHP 8.2.35 + Apache + MongoDB 1.x/2.x + GD + SQLite)
# (For fresh cloud builds with Docker Hub registry TLS, replace FROM with php:8.2-apache + apt/pecl)
# ==============================================================================

FROM s_website-web:latest

# 1. Add pdo_mysql from bundled /usr/src/php.tar.xz so secondary MySQL sync works cleanly
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql \
    && php -m | grep -qi "^mongodb$" \
    && php -m | grep -qi "^pdo_mysql$"

# 2. Configure Apache ServerName & Production PHP CA / Security Settings
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && { \
        echo 'curl.cainfo=/etc/ssl/certs/ca-certificates.crt'; \
        echo 'openssl.cafile=/etc/ssl/certs/ca-certificates.crt'; \
    } > /usr/local/etc/php/conf.d/thread-tale-ssl.ini

# 3. Install Separate Client & Admin Apache VirtualHosts + Safe Entrypoint
COPY docker/vhost-client.conf /etc/apache2/sites-available/vhost-client.conf
COPY docker/vhost-admin.conf /etc/apache2/sites-available/vhost-admin.conf
COPY docker/docker-entrypoint.sh /usr/local/bin/tt-docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/tt-docker-entrypoint.sh \
    && chmod +x /usr/local/bin/tt-docker-entrypoint.sh

# 4. Refresh Application Files (.env excluded via .dockerignore; injected at runtime via env_file)
WORKDIR /var/www/html
COPY . /var/www/html

# 5. Prepare Writable Runtime Directories
RUN mkdir -p /var/www/html/storage/logs/ratelimits /var/www/html/storage/mail_queue /var/www/html/storage/reports \
    /var/www/html/assets/uploads/products /var/www/html/assets/uploads/invoices /var/www/html/assets/images/categories \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/assets/uploads

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/tt-docker-entrypoint.sh"]
