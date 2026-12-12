# syntax=docker/dockerfile:1

# =========================================================
# Stage 1 — Frontend assets (Vite + Tailwind)
# =========================================================
FROM node:22-alpine AS assets

WORKDIR /build

COPY package.json package-lock.json .npmrc ./
# Cache mount npm: paket yang sudah diunduh dipakai ulang antar build.
RUN --mount=type=cache,target=/root/.npm \
    npm ci --no-audit --no-fund

COPY resources ./resources
COPY vite.config.js tailwind.config.js postcss.config.js ./

RUN npm run build


# =========================================================
# Stage 2 — Runtime: nginx + php-fpm dalam satu container
# =========================================================
FROM php:8.5-fpm-bookworm

ENV DEBIAN_FRONTEND=noninteractive

# ccache: hasil kompilasi ekstensi PHP di-cache agar build ulang jauh lebih cepat.
# Folder /usr/lib/ccache berisi symlink compiler; ditaruh paling depan di PATH
# membuat gcc/g++ otomatis lewat ccache.
ENV CCACHE_DIR=/root/.ccache \
    PATH="/usr/lib/ccache:${PATH}"

# ---------- System dependencies ----------
# Cache mount apt: daftar paket & file .deb tidak diunduh ulang tiap build.
# Symlink ccache di /usr/local/bin jadi jaring pengaman agar gcc/g++/cc
# benar-benar lewat ccache walau paket tidak membuat symlink-nya.
RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt,sharing=locked \
    rm -f /etc/apt/apt.conf.d/docker-clean \
    && echo 'Binary::apt::APT::Keep-Downloaded-Packages "true";' > /etc/apt/apt.conf.d/keep-cache \
    && apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        supervisor \
        git \
        curl \
        unzip \
        zip \
        ccache \
        pkg-config \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
    && rm -f /etc/nginx/sites-enabled/default \
    && ln -sf /usr/bin/ccache /usr/local/bin/cc \
    && ln -sf /usr/bin/ccache /usr/local/bin/gcc \
    && ln -sf /usr/bin/ccache /usr/local/bin/g++ \
    && ln -sf /usr/bin/ccache /usr/local/bin/c++

# ---------- PHP extensions (driver MySQL) ----------
# Catatan: opcache TIDAK di-install di sini karena sejak PHP 8.5 OPcache
# sudah dibangun built-in (non-optional) di dalam binary PHP. Menjalankan
# `docker-php-ext-install opcache` di PHP 8.5 justru gagal (exit code 2).
# Cache mount ccache agar kompilasi ekstensi tidak diulang dari nol.
RUN --mount=type=cache,target=/root/.ccache,sharing=locked \
    docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        intl \
        zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd

# ---------- Composer ----------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer


# =========================================================
# Laravel application
# =========================================================
WORKDIR /var/www/html

COPY composer.json composer.lock ./

# Cache mount composer: paket Composer tidak diunduh berulang antar build.
RUN --mount=type=cache,target=/tmp/composer-cache,sharing=locked \
    COMPOSER_CACHE_DIR=/tmp/composer-cache composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --no-progress \
        --optimize-autoloader \
        --no-scripts

COPY . .
COPY --from=assets /build/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative


# =========================================================
# Laravel directories & permissions
# =========================================================
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache


# =========================================================
# PHP / OPcache — dioptimalkan untuk limit 0.5 vCPU & 800MB
# =========================================================
RUN { \
        echo "memory_limit=256M"; \
        echo "upload_max_filesize=50M"; \
        echo "post_max_size=50M"; \
        echo "max_execution_time=120"; \
        echo "max_input_time=120"; \
        echo "expose_php=Off"; \
        echo "variables_order=EGPCS"; \
        echo "output_buffering=4096"; \
        echo "realpath_cache_size=4096k"; \
        echo "realpath_cache_ttl=600"; \
        echo "zlib.output_compression=Off"; \
        echo "opcache.enable=1"; \
        echo "opcache.enable_cli=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "opcache.jit_buffer_size=0"; \
    } > /usr/local/etc/php/conf.d/zz-production.ini


# =========================================================
# nginx + php-fpm + supervisor
# =========================================================
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zzz-app.conf
COPY docker/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/supervisord.conf"]
