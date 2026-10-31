# ==============================================================================
# Thread & Tale - Enterprise Dockerfile for Cloud Deployment
# Platforms: Render.com / Koyeb / Railway / Google Cloud Run (100% Free Tiers)
# Base Image: PHP 8.2 with Apache & Native MongoDB Driver Extension
# ==============================================================================

FROM php:8.2-apache

# 1. Install System Dependencies & Build Tools
RUN apt-get update && apt-get install -y --no-install-recommends \
    libssl-dev \
    libcurl4-openssl-dev \
    pkg-config \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# 2. Configure and Install Core PHP Extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo \
        zip \
        opcache

# 3. Install and Enable Native MongoDB Extension via PECL
RUN pecl install mongodb \
    && docker-php-ext-enable mongodb

# 4. Enable Apache Modules
RUN a2enmod rewrite headers ssl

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

# 6. Copy Application Source Code
WORKDIR /var/www/html
COPY . /var/www/html

# 7. Create storage and logs directories with secure Apache ownership
RUN mkdir -p /var/www/html/storage/reports /var/www/html/logs /var/www/html/assets/uploads/products \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage /var/www/html/logs /var/www/html/assets/uploads

# 8. Configure Apache VirtualHost to dynamically listen on Render/Cloud $PORT (default 80)
RUN sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf
ENV PORT=80

EXPOSE 80

# 9. Launch Apache in Foreground
CMD ["apache2-foreground"]

