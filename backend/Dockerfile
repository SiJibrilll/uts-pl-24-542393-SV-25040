# =========================================================================
# BACKEND LARAVEL DENGAN FRANKENPHP SERVER (HARDENED: PINNED, ALPINE, NON-ROOT)
# =========================================================================
FROM dunglas/frankenphp:1.14.2-php8.4-alpine AS base

# Pasang ekstensi PHP yang dibutuhkan untuk PostgreSQL, MySQL, dan Laravel
RUN install-php-extensions pdo_pgsql pgsql pdo_mysql bcmath intl zip

# Pasang Composer resmi dengan versi semver terkunci
COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer

# Buat user dan group non-root (UID/GID 1000)
RUN addgroup -g 1000 -S appuser && \
    adduser -u 1000 -S appuser -G appuser

WORKDIR /app

# Siapkan direktori writable untuk FrankenPHP/Caddy & aplikasi dengan kepemilikan non-root
RUN mkdir -p /data/caddy /config/caddy /app/storage/framework/cache/data \
             /app/storage/framework/sessions /app/storage/framework/views \
             /app/storage/logs /app/bootstrap/cache && \
    chown -R appuser:appuser /app /data/caddy /config/caddy

# Salin manifes dependensi terlebih dahulu demi optimasi layer caching
COPY --chown=appuser:appuser composer.json composer.lock ./

# Pasang dependensi PHP mode produksi tanpa dev packages
RUN composer install --no-dev --no-scripts --prefer-dist --no-autoloader --no-interaction && \
    chown -R appuser:appuser /app/vendor

# Salin seluruh source code backend aplikasi dengan kepemilikan langsung ke appuser
COPY --chown=appuser:appuser . .

# Generate autoloader teroptimasi dan atur permission aman (tanpa chmod 777)
RUN composer dump-autoload --optimize --no-dev && \
    chmod 755 /app/docker-entrypoint.sh && \
    chown -R appuser:appuser /app/storage /app/bootstrap/cache /app/vendor && \
    chmod -R 775 /app/storage /app/bootstrap/cache

# Arahkan direktori runtime Caddy ke path writable milik appuser
ENV XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

# Jalankan proses container sebagai user non-root
USER appuser

EXPOSE 8000

ENTRYPOINT ["/app/docker-entrypoint.sh"]
