# ==============================================================================
# Thread & Tale - Enterprise Dockerfile
# Base Image: PHP 8.2 with Apache & PDO SQLite / GD / MongoDB Drivers
# ==============================================================================

FROM php:8.2-apache

# 1. Install System Dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    libssl-dev \
    libcurl4-openssl-dev \
    pkg-config \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    sqlite3 \
    libsqlite3-dev \
    zip \
    unzip \
    ca-certificates \
    curl \
    && rm -rf /var/lib/apt/lists/*

# 2. Configure and Install Core PHP Extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo \
        pdo_sqlite \
        zip \
        opcache

# 3. Install MongoDB extension (allow fallback if network restricts PECL)
RUN pecl install mongodb && docker-php-ext-enable mongodb || true

# 4. Enable Apache Modules
RUN a2enmod rewrite headers

# 5. Production PHP Configuration
RUN { \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.interned_strings_buffer=8'; \
        echo 'opcache.max_accelerated_files=4000'; \
        echo 'opcache.revalidate_freq=2'; \
        echo 'opcache.fast_shutdown=1'; \
        echo 'opcache.enable_cli=1'; \
        echo 'upload_max_filesize=32M'; \
        echo 'post_max_size=32M'; \
        echo 'memory_limit=256M'; \
        echo 'date.timezone=Asia/Kolkata'; \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
    } > /usr/local/etc/php/conf.d/thread-tale-prod.ini

# 6. Set Working Directory & Copy Codebase
WORKDIR /var/www/html
COPY . /var/www/html

# 7. Create needed storage dirs & set proper Apache permissions
RUN mkdir -p /var/www/html/storage/reports /var/www/html/logs /var/www/html/assets/uploads/products /var/www/html/assets/uploads/invoices \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/logs /var/www/html/assets/uploads

# 8. Configure Apache VirtualHost
ENV PORT=80
EXPOSE 80

# 9. Launch Apache
CMD ["apache2-foreground"]
