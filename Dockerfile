# 1. Build CSS/JS dari branch frontend
FROM node:22-alpine AS assets
WORKDIR /fe
COPY --from=frontend_src . .
RUN npm install && npm run build

# 2. Container frontend: nginx + PHP + Laravel
FROM php:8.4-fpm AS frontend
RUN apt-get update && apt-get install -y nginx git unzip \
    && docker-php-ext-install pdo_mysql \
    && rm /etc/nginx/sites-enabled/default
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
COPY . .
COPY --from=frontend_src resources/views resources/views
COPY --from=assets /fe/public/build public/build
COPY docker/nginx/frontend.conf /etc/nginx/conf.d/default.conf
# Logo di Blade diganti jadi gambar dari container storage
RUN find resources/views -name '*.php' -exec perl -0pi -e \
    's{(brand-mark[^>]*>\s*)<svg.*?</svg>}{$1<img src="/icons/logo.svg" width="24" alt="Logo">}gs' {} +
RUN composer install --no-dev --optimize-autoloader && chown -R www-data storage bootstrap/cache
# nginx (www-data) harus bisa membaca file statis, apa pun izin file di server
RUN chmod -R a+rX public
CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]

# 3. Container storage: logo, icon, foto
FROM nginx:alpine AS storage
COPY docker/nginx/storage.conf /etc/nginx/conf.d/default.conf
COPY docker/icons /files/icons
COPY --from=assets /fe/public/build/assets /files/build/assets
RUN mkdir /files/storage && chown 33:33 /files/storage
