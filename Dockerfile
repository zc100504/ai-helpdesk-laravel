# Bantu Desa — Laravel web app (production image)
#
#   docker build -t bantu-desa-web .
#
# Three stages: build the Vite assets (public/build is gitignored), install
# composer packages without dev tools, then a PHP 8.2 + Apache runtime that
# serves public/. Base images come from mirror.gcr.io (Google's copy of the
# official Docker Hub images; Docker Hub downloads fail on the dev network).
# Secrets are never baked in: the .env is passed at run time
# (docker-compose.yml → env_file). See docs/deployment.md.

# ── 1. Front-end assets (Tailwind + home demo JS) ─────────────────────────────
FROM mirror.gcr.io/library/node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ── 2. PHP dependencies (no dev packages) ─────────────────────────────────────
FROM mirror.gcr.io/library/composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader --ignore-platform-req=ext-*
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ── 3. Runtime ────────────────────────────────────────────────────────────────
FROM mirror.gcr.io/library/php:8.2-apache

# pdo_pgsql for Supabase, intl for Carbon translatedFormat, opcache for speed
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev \
 && docker-php-ext-install pdo_pgsql intl zip opcache \
 && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-bantu-desa.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers remoteip

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

# Laravel writes only to storage/ and bootstrap/cache
RUN rm -rf tests node_modules .env \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

# tr strips Windows line endings (octal 015 = CR) in case a checkout converted them
COPY docker/entrypoint.sh /tmp/entrypoint.sh
RUN tr -d '\015' < /tmp/entrypoint.sh > /usr/local/bin/bantu-entrypoint \
 && chmod +x /usr/local/bin/bantu-entrypoint && rm /tmp/entrypoint.sh

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["bantu-entrypoint"]
CMD ["apache2-foreground"]
