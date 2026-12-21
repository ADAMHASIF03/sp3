# syntax=docker/dockerfile:1.7
# ---------------------------------------------------------------------------
# E-Soal Selidik — production image
#
#   Targets:  app  → PHP-FPM 8.4 + Chromium (serves PHP, runs queue/scheduler)
#             web  → nginx + compiled front-end assets
#
#   Build:    docker compose build
# ---------------------------------------------------------------------------

# Versions: see "Versions" in CLAUDE.md. Change a major version there, here and
# in .github/workflows/tests.yml together.
#
# PHP must match the PHP that composer.lock was resolved on (composer.json pins
# the platform to 8.4.1). Herd and CI both run 8.4; on 8.3 the app refuses to
# boot with "Composer detected issues in your platform".
# Node 26 (LTS) is the same major as Herd and CI. Both images are bookworm,
# so the node binary copied into the PHP image below runs on the same libc.
# Patch releases need no edit: deploy builds with --pull.
ARG PHP_VERSION=8.4
ARG NODE_VERSION=26


# ---------------------------------------------------------------------------
# 1. Composer dependencies
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

# Copy manifests first so this layer is cached until dependencies actually change.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction \
        --no-progress \
        --ignore-platform-req=php

COPY . .

# --no-scripts: package:discover needs a bootable app (APP_KEY, .env). We run it
# in the entrypoint at container start instead, where the real env is present.
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts


# ---------------------------------------------------------------------------
# 2. Front-end assets (Vite 7 + Tailwind 4)
# ---------------------------------------------------------------------------
FROM node:${NODE_VERSION}-bookworm-slim AS assets

# We use the distro Chromium at runtime, so never download Puppeteer's copy.
ENV PUPPETEER_SKIP_DOWNLOAD=true

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

# The whole tree, not just resources/ — Tailwind v4 scans PHP too, and your
# getScoreColor()/getScoreBar() helpers return class strings from app/.
# Without app/ present those classes get tree-shaken out of the CSS.
COPY . .

# vendor/ is excluded by .dockerignore (it is rebuilt in the vendor stage), but
# resources/css/app.css reaches into it:
#
#   @import "../../vendor/livewire/flux/dist/flux.css";
#   @import "../../vendor/power-components/livewire-powergrid/resources/css/base.css";
#   @source "../../vendor/livewire/livewire/src";
#   @source "../../vendor/livewire/flux/stubs/**/*.blade.php";
#
# The @source lines fail quietly — a glob that matches nothing just means those
# classes get tree-shaken out, so the build passes and the UI is subtly wrong.
# The @import is a hard error:
#
#   [@tailwindcss/vite:generate:build] Can't resolve
#   '../../vendor/livewire/flux/dist/flux.css' in '/app/resources/css'
#
# It only shows up in Docker, because a Herd checkout always has vendor/ sitting
# there. Pull it from the vendor stage so the CSS builds against the same
# dependency set the app will run on.
COPY --from=vendor /app/vendor ./vendor

RUN npm run build


# ---------------------------------------------------------------------------
# 3. Node runtime (Browsershot shells out to `node`, so it must exist at runtime)
# ---------------------------------------------------------------------------
FROM node:${NODE_VERSION}-bookworm-slim AS noderuntime


# ---------------------------------------------------------------------------
# 4. Application runtime — PHP-FPM + Chromium
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-bookworm AS app

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        gosu \
        unzip \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        # Newer Node builds (copied in below) link against it; without it
        # `node` dies with "libatomic.so.1: cannot open shared object file".
        libatomic1 \
        # --- Browsershot ---
        chromium \
        fonts-liberation \
        fonts-dejavu-core \
        fonts-noto-color-emoji \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        gd \
        zip \
        intl \
        bcmath \
        exif \
        pcntl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# phpredis. Not bundled with PHP, so it has to be compiled — without it,
# SESSION_DRIVER/CACHE_STORE/QUEUE_CONNECTION=redis fail at the first request
# with "Please make sure the PHP Redis extension is installed and enabled".
# $PHPIZE_DEPS is the toolchain the official PHP image ships for exactly this;
# it is purged again so the compiler does not ride along into production.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends $PHPIZE_DEPS; \
    pecl install redis; \
    docker-php-ext-enable redis; \
    apt-get purge -y --auto-remove $PHPIZE_DEPS; \
    rm -rf /var/lib/apt/lists/* /tmp/pear

# Node + npm, lifted from the official image. Same Debian base, so glibc and
# libstdc++ are already here; libatomic1 is installed above for the same reason
# the official node image installs it.
COPY --from=noderuntime /usr/local/bin/node /usr/local/bin/node
COPY --from=noderuntime /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    # Fail here, by name, if the copied binary is missing a shared library.
    && node --version && npm --version

ENV PUPPETEER_SKIP_DOWNLOAD=true \
    PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium \
    NODE_PATH=/var/www/html/node_modules \
    CONTAINER_ROLE=app

# Chromium (Browsershot) needs writable config/cache/data dirs. It defaults to
# www-data's HOME (/var/www), which is not writable, so it dies on launch with
# "Failed to create headless user data directory" / a crashpad error and every
# PDF export fails. gosu resets HOME when it drops to www-data but leaves XDG_*
# alone, so point these at /tmp. Also gives tinker (psysh) a writable config dir.
ENV XDG_CONFIG_HOME=/tmp/.chromium \
    XDG_CACHE_HOME=/tmp/.chromium \
    XDG_DATA_HOME=/tmp/.chromium

WORKDIR /var/www/html

COPY docker/php/php.ini  /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf

# Runtime JS deps. Production deps only — that's puppeteer (which Browsershot
# require()s) and chart.js. Chromium download is skipped above: production uses
# the distro chromium (PUPPETEER_EXECUTABLE_PATH), not Puppeteer's own copy.
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund && npm cache clean --force

COPY . .
COPY --from=vendor /app/vendor       ./vendor
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/app/public \
        storage/logs \
        bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

EXPOSE 9000

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm", "-F"]


# ---------------------------------------------------------------------------
# 5. Web tier — nginx serving public/, proxying PHP to the app container
# ---------------------------------------------------------------------------
FROM nginx:1.31-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY --from=assets /app/public /var/www/html/public

# Resolves against the storage-app volume mounted at /var/www/html/storage/app
RUN ln -sfn ../storage/app/public /var/www/html/public/storage

EXPOSE 80
