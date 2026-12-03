FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libssl-dev \
    libcurl4-openssl-dev \
    pkg-config \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libsqlite3-dev \
    ca-certificates \
    curl \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_sqlite zip opcache

RUN pecl install mongodb && docker-php-ext-enable mongodb || true

RUN a2enmod rewrite headers \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/thread-tale.ini

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/assets/uploads/invoices /var/www/html/assets/uploads/products /var/www/html/storage/mail_queue \
    && chown -R www-data:www-data /var/www/html/assets/uploads /var/www/html/storage
