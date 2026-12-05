
FROM php:8.5-apache-bookworm

# Install Composer and Node.js
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22-bookworm-slim /usr/local/ /usr/local/

# Install PHP extensions and configure Apache
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libicu-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    exif \
    gd \
    intl \
    pcntl \
    pdo_pgsql \
    sockets \
    zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Install PHP dependencies
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts \
    --no-autoloader

# Install frontend dependencies
COPY package.json package-lock.json ./

RUN npm ci

# Copy application source
COPY . .

# Generate optimized dependencies and production assets
RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && npm run build

# Configure Apache
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf

# Configure startup
COPY docker/entrypoint.sh /usr/local/bin/nexusops-entrypoint

RUN chmod +x /usr/local/bin/nexusops-entrypoint \
    && mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/nexusops-entrypoint"]

CMD ["apache2-foreground"]
