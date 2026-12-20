# Kode frontend (Blade + CSS/JS) datang dari branch "frontend" lewat build context
# tambahan bernama frontend_src (lihat docker-compose.yml, FRONTEND_SRC).

FROM node:22-alpine AS frontend-build
WORKDIR /fe
COPY --from=frontend_src package.json vite.config.js ./
COPY --from=frontend_src resources ./resources
RUN npm install && npm run build

# Container frontend: menyajikan CSS/JS hasil build di /build/.
FROM nginx:alpine AS frontend
COPY docker/nginx/frontend.conf /etc/nginx/conf.d/default.conf
COPY --from=frontend-build /fe/public/build /usr/share/nginx/html/build

FROM php:8.4-fpm AS app
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libonig-dev libxml2-dev \
    && docker-php-ext-install pdo_mysql mbstring zip exif pcntl bcmath gd \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
COPY . .
# Blade tetap dirender oleh PHP, jadi view frontend harus ada di container app.
# manifest.json dibutuhkan @vite untuk tahu nama file CSS/JS ber-hash.
COPY --from=frontend_src resources/views ./resources/views
COPY --from=frontend-build /fe/public/build/manifest.json ./public/build/manifest.json
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

FROM nginx:alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/public /var/www/public
RUN rm -rf /var/www/public/storage && ln -s /var/www/storage/app/public /var/www/public/storage
