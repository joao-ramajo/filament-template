# ─── Stage 1: Frontend ────────────────────────────────────────────────────────
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --prefer-offline

COPY vite.config.js ./
COPY tailwind.config.js* postcss.config.js* tsconfig.json* ./
COPY resources ./resources
COPY public ./public
COPY bootstrap ./bootstrap

RUN npm run build

# ─── Stage 2: PHP App ─────────────────────────────────────────────────────────
FROM php:8.4-fpm

ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions \
    /usr/local/bin/install-php-extensions

RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions bcmath exif gd intl mbstring opcache pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

RUN { \
      echo "opcache.enable=1"; \
      echo "opcache.validate_timestamps=0"; \
      echo "opcache.memory_consumption=192"; \
      echo "opcache.interned_strings_buffer=16"; \
      echo "opcache.max_accelerated_files=20000"; \
    } > /usr/local/etc/php/conf.d/opcache-production.ini

# Pool FPM com clear_env=no para herdar APP_KEY e demais vars
RUN { \
      echo "[www]"; \
      echo "user = www-data"; \
      echo "group = www-data"; \
      echo "listen = 9000"; \
      echo "pm = dynamic"; \
      echo "pm.max_children = 10"; \
      echo "pm.start_servers = 2"; \
      echo "pm.min_spare_servers = 1"; \
      echo "pm.max_spare_servers = 3"; \
      echo "clear_env = no"; \
    } > /usr/local/etc/php-fpm.d/www.conf

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist \
    --no-scripts --no-plugins

COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi

RUN cp -a /var/www/public /opt/public-template \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

COPY docker/php/start.sh /usr/local/bin/start-template-app
RUN chmod +x /usr/local/bin/start-template-app

EXPOSE 9000
ENTRYPOINT ["start-template-app"]
