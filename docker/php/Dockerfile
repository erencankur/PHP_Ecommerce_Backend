# ──────────────────────────────────────────────────────────────
# E-Commerce PHP Backend — Production-ready image (PHP 8.2 + FPM)
# Optimized for Coolify deployment.
# Multi-stage: 1) composer deps, 2) runtime (php-fpm + nginx via supervisor)
# ──────────────────────────────────────────────────────────────

# ---- Stage 1: Composer dependencies ----
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-reqs

# ---- Stage 2: Runtime ----
FROM php:8.2-fpm-alpine AS runtime

# System packages + build deps for PHP extensions
RUN apk add --no-cache \
        nginx \
        supervisor \
        bash \
        icu-dev \
        oniguruma-dev \
        libzip-dev \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mysqli \
        intl \
        mbstring \
        bcmath \
        zip \
        opcache \
    && apk del .build-deps

# Production PHP & OPcache settings
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisord.conf

WORKDIR /var/www/html

# Application source
COPY . .
# Vendored dependencies from stage 1
COPY --from=vendor /app/vendor ./vendor

# Permissions for runtime-writable paths
RUN mkdir -p storage/logs storage/cache \
    && chown -R www-data:www-data /var/www/html storage \
    && chmod -R 775 storage

EXPOSE 8080

# Healthcheck hits the app's /health endpoint
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8080/health || exit 1

CMD ["supervisord", "-c", "/etc/supervisord.conf"]
