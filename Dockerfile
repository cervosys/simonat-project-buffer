# ==============================================================================
# Stage 1: Build Frontend Assets (Vite + Tailwind CSS v4)
# ==============================================================================
FROM node:20-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources

RUN npm ci && npm run build


# ==============================================================================
# Stage 2: Production PHP 8.3 + Apache Runtime for SIMONAT (Laravel 12)
# ==============================================================================
FROM php:8.3-apache-bookworm AS app

# Install system dependencies & PHP extensions required by Laravel, MySQL, GD/WebP, Intl
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        mysqli \
        opcache \
        pcntl \
        pdo_mysql \
        zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Install Composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first for better Docker layer caching
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN for attempt in 1 2 3; do \
        composer install \
            --no-dev \
            --no-interaction \
            --no-progress \
            --prefer-dist \
            --optimize-autoloader \
            --no-scripts && break; \
        echo "Composer install gagal (percobaan $attempt/3), mengulang..." >&2; \
        sleep 3; \
        if [ "$attempt" -eq 3 ]; then exit 1; fi; \
    done

# Copy application source & built frontend assets
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Configure Apache & PHP
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/conf.d/simonat.ini /usr/local/etc/php/conf.d/simonat.ini

# Configure entrypoint (normalize CRLF -> LF for Windows hosts)
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# Prepare writable directories and optimize autoloader
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        public/uploads/avatars \
    && composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads/avatars \
    && chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads/avatars

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=25s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
