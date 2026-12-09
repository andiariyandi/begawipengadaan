
FROM php:8.2-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git unzip curl \
    libicu-dev libzip-dev \
    libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install mysqli pdo_mysql intl zip gd \
    && docker-php-ext-enable sodium opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# PHP upload configuration
RUN printf '%s\n' \
    'upload_max_filesize = 128M' \
    'post_max_size = 128M' \
    'memory_limit = 256M' \
    'max_execution_time = 300' \
    'max_input_time = 300' \
    > /usr/local/etc/php/conf.d/uploads.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

CMD ["php-fpm"]
