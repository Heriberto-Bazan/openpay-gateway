FROM php:8.2-fpm-alpine

# ─── Argumentos de build ───────────────────────────────────────────────────
ARG APP_ENV=dev

# ─── Dependencias del sistema ──────────────────────────────────────────────
RUN apk add --no-cache \
    bash \
    curl \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS

# ─── Extensiones PHP ───────────────────────────────────────────────────────
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    pgsql \
    zip \
    intl \
    mbstring \
    opcache \
    sockets

# ─── Redis extension ───────────────────────────────────────────────────────
RUN pecl install redis && docker-php-ext-enable redis

# ─── Composer ──────────────────────────────────────────────────────────────
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# ─── Configuración PHP ─────────────────────────────────────────────────────
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf

# ─── Working directory ─────────────────────────────────────────────────────
WORKDIR /var/www/html

# ─── Permisos ──────────────────────────────────────────────────────────────
RUN addgroup -g 1000 appgroup && \
    adduser -u 1000 -G appgroup -s /bin/sh -D appuser && \
    chown -R appuser:appgroup /var/www/html

USER appuser

EXPOSE 9000
