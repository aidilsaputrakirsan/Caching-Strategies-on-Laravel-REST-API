# =====================================================================
# Laravel app image — PHP 8.3 FPM + extensions + Swoole (for Octane).
# Pinned to 8.3 deliberately (paper stack), even though the host PHP is
# 8.2 and the composer image used for scaffolding reported 8.5.
# The php:8.3-fpm base ships BOTH the `php` CLI and the `php-fpm` SAPI,
# so this single image serves three roles via different compose commands:
#   - php-fpm baseline           (command: php-fpm)
#   - octane/swoole app server   (command: php artisan octane:start --server=swoole ...)
#   - one-off artisan/seeder     (run via `docker compose run`)
# =====================================================================
FROM php:8.3-fpm

# --- system deps ---
# libbrotli-dev is required by recent Swoole (brotli enabled by default).
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libonig-dev \
        libmemcached-dev zlib1g-dev libssl-dev \
        libbrotli-dev \
        default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# --- core PHP extensions ---
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring zip bcmath pcntl

# --- PECL extensions (split so failures localise) ---
RUN pecl install redis && docker-php-ext-enable redis
RUN pecl install memcached && docker-php-ext-enable memcached
RUN pecl install swoole && docker-php-ext-enable swoole

# --- composer ---
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# --- opcache tuned for benchmark realism (production-like, timestamps off) ---
RUN { \
      echo "opcache.enable=1"; \
      echo "opcache.enable_cli=1"; \
      echo "opcache.memory_consumption=256"; \
      echo "opcache.max_accelerated_files=20000"; \
      echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /var/www/html

# default = php-fpm; overridden per service in docker-compose.yml
CMD ["php-fpm"]
