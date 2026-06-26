FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
    RUN composer install --optimize-autoloader --no-interaction --no-scripts

FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM php:8.3-cli-alpine
RUN apk add --no-cache \
    curl \
    zip \
    unzip \
    oniguruma-dev \
    libxml2-dev \
    sqlite-dev

RUN docker-php-ext-install \
    pdo_sqlite \
    mbstring \
    xml \
    bcmath \
    fileinfo

WORKDIR /app
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=build /app/public/build /app/public/build
RUN rm -f bootstrap/cache/packages.php && php artisan package:discover --ansi

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["docker-entrypoint.sh"]
